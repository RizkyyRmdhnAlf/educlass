<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Attachment;
use App\Models\AppNotification;
use App\Models\Material;
use App\Models\Submission;
use App\Models\SubmissionVersion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** PRD 4.2 — LMS */
class LearningTest extends TestCase
{
    private function assignment(array $a = []): Assignment
    {
        return $this->course->assignments()->create($a + ['title' => 'Latihan', 'instructions' => 'Kerjakan', 'due_at' => now()->addDay(), 'weight' => 1, 'allow_resubmit' => true, 'allow_late' => true, 'published_at' => now()]);
    }

    private function submit($who, Assignment $a, array $data = [])
    {
        return $this->as($who)->post("/siswa/tugas/{$a->id}", $data + ['text' => 'Jawabanku', 'key' => (string) \Str::uuid()]);
    }

    public function test_materi_draf_tidak_terlihat_siswa(): void
    {
        $this->as($this->guruA)->post("/guru/kelas/{$this->course->id}/materi", ['title' => 'Draf rahasia', 'files' => [$this->pdf('a.pdf')]])->assertSessionHasNoErrors();
        $m = Material::sole();
        $file = $m->attachments()->sole();
        $this->as($this->ani)->get("/siswa/kelas/{$this->course->id}")->assertOk()->assertDontSee('Draf rahasia');
        $this->as($this->ani)->get("/siswa/materi/{$m->id}")->assertForbidden();
        $this->as($this->ani)->get("/lampiran/{$file->id}")->assertForbidden();
        $this->assertSame(0, AppNotification::count());

        $this->as($this->guruA)->put("/guru/materi/{$m->id}", ['title' => 'Materi terbit', 'publish' => 1]);
        $this->as($this->ani)->get("/siswa/materi/{$m->id}")->assertOk()->assertSee('Materi terbit');
        $this->as($this->ani)->get("/lampiran/{$file->id}")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->as($this->cici)->get("/siswa/materi/{$m->id}")->assertForbidden();
        $this->as($this->cici)->get("/lampiran/{$file->id}")->assertForbidden();
        $this->assertSame(2, AppNotification::where('type', 'materi')->count()); // hanya siswa X-1
    }

    public function test_pengumpulan_mencatat_waktu_server_versi_dan_tanda_terima(): void
    {
        $a = $this->assignment();
        $this->submit($this->ani, $a)->assertSessionHas('ok');
        $this->travel(2)->days();
        $this->submit($this->ani, $a, ['text' => 'Versi dua'])->assertSessionHas('ok');
        [$v1, $v2] = SubmissionVersion::orderBy('version')->get()->all();
        $this->assertSame([1, 2], [$v1->version, $v2->version]);
        $this->assertFalse($v1->is_late);
        $this->assertTrue($v2->is_late);
        $this->assertNotSame($v1->receipt, $v2->receipt);
        $this->as($this->ani)->get("/siswa/tugas/{$a->id}")->assertSee($v1->receipt)->assertSee($v2->receipt);
    }

    public function test_kirim_ganda_dengan_kunci_sama_hanya_satu_versi(): void
    {
        $a = $this->assignment();
        $this->submit($this->ani, $a, ['key' => 'sama']);
        $this->submit($this->ani, $a, ['key' => 'sama']);
        $this->assertSame(1, SubmissionVersion::count());
    }

    public function test_aturan_kirim_ulang_dan_terlambat(): void
    {
        $once = $this->assignment(['allow_resubmit' => false]);
        $this->submit($this->ani, $once);
        $this->submit($this->ani, $once)->assertSessionHas('error');
        $strict = $this->assignment(['allow_late' => false, 'due_at' => now()->addMinute()]);
        $this->travel(2)->minutes();
        $this->submit($this->ani, $strict)->assertSessionHas('error');
        $this->assertSame(1, SubmissionVersion::count());
    }

    public function test_unggahan_gagal_tidak_dianggap_berhasil(): void
    {
        $a = $this->assignment();
        $this->submit($this->ani, $a, ['files' => [UploadedFile::fake()->create('virus.php', 5)]])->assertSessionHasErrors('files.0');
        $this->submit($this->ani, $a, ['text' => '', 'files' => []])->assertSessionHasErrors('text');
        $this->submit($this->ani, $a, ['files' => [UploadedFile::fake()->create('besar.pdf', 11 * 1024, 'application/pdf')]])->assertSessionHasErrors('files.0');
        $this->assertSame(0, SubmissionVersion::count());

        // Penyimpanan rusak di berkas kedua: tidak ada versi, tidak ada sisa berkas
        Storage::shouldReceive('disk')->andReturn($disk = \Mockery::mock());
        $disk->shouldReceive('putFileAs')->twice()->andReturn('lampiran/a.pdf', false);
        $disk->shouldReceive('size')->andReturn($this->pdf('a.pdf')->getSize());
        $disk->shouldReceive('delete')->once()->with(['lampiran/a.pdf']);
        $this->submit($this->ani, $a, ['files' => [$this->pdf('a.pdf'), $this->pdf('b.pdf')]])->assertStatus(500);
        $this->assertSame(0, SubmissionVersion::count());
        $this->assertSame(0, Attachment::count());
        $this->assertSame(0, (int) Submission::sum('latest_version'));
        $this->assertDatabaseHas('metric_events', ['name' => 'assignment.submit', 'outcome' => 'error']);
    }

    public function test_siswa_lain_guru_lain_dan_admin_tidak_bisa_mengunduh_jawaban(): void
    {
        $a = $this->assignment();
        $this->submit($this->ani, $a, ['files' => [$this->pdf('jawaban ani.pdf')]])->assertSessionHasNoErrors();
        $id = Attachment::sole()->id;
        $this->as($this->ani)->get("/lampiran/$id")->assertOk()->assertDownload('jawaban ani.pdf');
        $this->as($this->guruA)->get("/lampiran/$id")->assertOk();
        foreach ([$this->budi, $this->cici, $this->guruB, $this->admin] as $who) {
            $this->as($who)->get("/lampiran/$id")->assertForbidden();
        }
        $this->assertStringStartsWith('lampiran/', Attachment::sole()->path);
        $this->assertStringNotContainsString('ani', Attachment::sole()->path);
    }

    public function test_nilai_hanya_terlihat_setelah_publikasi(): void
    {
        $a = $this->assignment();
        $this->submit($this->ani, $a);
        $s = Submission::sole();
        $this->as($this->guruA)->put("/guru/pengumpulan/{$s->id}", ['score' => 87.5, 'feedback' => 'Bagus sekali', 'version' => 1])->assertSessionHasNoErrors();
        foreach (["/siswa/tugas/{$a->id}", '/siswa/nilai', '/siswa/tugas', "/siswa/kelas/{$this->course->id}"] as $url) {
            $this->as($this->ani)->get($url)->assertOk()->assertDontSee('87,5')->assertDontSee('Bagus sekali')->assertDontSee('Dinilai');
        }
        $this->as($this->guruA)->post("/guru/tugas/{$a->id}/terbitkan");
        $this->as($this->ani)->get("/siswa/tugas/{$a->id}")->assertSee('87,5')->assertSee('Bagus sekali');
        $this->as($this->budi)->get('/siswa/nilai')->assertDontSee('87,5');
    }

    public function test_penilaian_versi_lama_ditolak_bila_ada_versi_baru(): void
    {
        $a = $this->assignment();
        $this->submit($this->ani, $a);
        $s = Submission::sole();
        $this->submit($this->ani, $a);
        $this->as($this->guruA)->put("/guru/pengumpulan/{$s->id}", ['score' => 90, 'version' => 1])->assertSessionHas('error');
        $this->assertNull($s->fresh()->score);
        $this->as($this->guruA)->put("/guru/pengumpulan/{$s->id}", ['score' => 101, 'version' => 2])->assertSessionHasErrors('score');
    }

    public function test_guru_hanya_mengakses_kelas_yang_ditugaskan(): void
    {
        $a = $this->assignment();
        $this->submit($this->ani, $a);
        $s = Submission::sole();
        foreach (["/guru/kelas/{$this->course->id}", "/guru/tugas/{$a->id}", "/guru/pengumpulan/{$s->id}", "/guru/kelas/{$this->course->id}/tugas/baru", "/guru/rekap?ruang={$this->course->id}"] as $url) {
            $this->as($this->guruB)->get($url)->assertForbidden();
        }
        $this->as($this->guruB)->put("/guru/pengumpulan/{$s->id}", ['score' => 0, 'version' => 1])->assertForbidden();
        $this->as($this->guruB)->post("/guru/kelas/{$this->course->id}/materi", ['title' => 'x'])->assertForbidden();
        $this->as($this->guruB)->delete("/guru/tugas/{$a->id}")->assertForbidden();
    }

    public function test_teks_pengguna_selalu_di_escape(): void
    {
        $a = $this->assignment(['instructions' => '<script>alert(1)</script> https://contoh.test/a"onmouseover="x']);
        $html = $this->as($this->ani)->get("/siswa/tugas/{$a->id}")->getContent();
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringNotContainsString('"onmouseover="', $html);
        $this->as($this->guruA)->post("/guru/kelas/{$this->course->id}/materi", ['title' => 'x', 'link' => 'javascript:alert(1)'])->assertSessionHasErrors('link');
    }

    public function test_pengumuman_mengirim_notifikasi_ke_kelas(): void
    {
        $this->as($this->guruA)->post("/guru/kelas/{$this->course->id}/pengumuman", ['title' => 'Bawa buku', 'body' => 'Besok']);
        $this->assertEqualsCanonicalizing([$this->ani->user_id, $this->budi->user_id], AppNotification::pluck('user_id')->all());
        $n = AppNotification::where('user_id', $this->ani->user_id)->sole();
        $this->as($this->budi)->get("/notifikasi/{$n->id}")->assertNotFound();
        $this->as($this->ani)->get("/notifikasi/{$n->id}")->assertRedirect("/siswa/kelas/{$this->course->id}#pengumuman");
        $this->assertNotNull($n->fresh()->read_at);
    }
}
