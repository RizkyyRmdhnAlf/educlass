<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\AuditLog;
use App\Services\AttendanceService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** PRD 4.1 — Smart Attendance */
class AttendanceTest extends TestCase
{
    private function open(array $data = []): AttendanceSession
    {
        $this->as($this->guruA)->post('/guru/absensi', $data + ['course_id' => $this->course->id, 'late_minutes' => 15, 'duration_minutes' => 90])->assertSessionHasNoErrors()->assertRedirect();

        return AttendanceSession::latest('id')->first();
    }

    private function token(AttendanceSession $s): string
    {
        return app(AttendanceService::class)->token($s);
    }

    public function test_siswa_hadir_lewat_qr_lalu_terlambat_setelah_batas(): void
    {
        $s = $this->open();
        $this->travel(5)->minutes();
        $this->as($this->ani)->postJson('/siswa/absensi', ['token' => $this->token($s)])->assertOk()->assertJson(['status' => 'hadir', 'duplicate' => false]);
        $this->travel(11)->minutes();
        $this->as($this->budi)->postJson('/siswa/absensi', ['code' => strtolower($s->code)])->assertOk()->assertJson(['status' => 'terlambat']);
        $this->assertDatabaseHas('attendance_records', ['student_id' => $this->budi->id, 'method' => 'kode', 'status' => 'terlambat']);
    }

    public function test_siswa_kelas_lain_ditolak(): void
    {
        $s = $this->open();
        $this->as($this->cici)->postJson('/siswa/absensi', ['token' => $this->token($s)])->assertStatus(403)->assertJson(['reason' => 'not_enrolled']);
        $this->as($this->cici)->postJson('/siswa/absensi', ['code' => $s->code])->assertStatus(403);
        $this->assertSame(0, AttendanceRecord::count());
    }

    public function test_siswa_yang_sudah_keluar_kelas_ditolak(): void
    {
        $s = $this->open();
        $this->ani->enrollments()->update(['left_at' => now()]);
        $this->as($this->ani)->postJson('/siswa/absensi', ['token' => $this->token($s)])->assertStatus(403);
    }

    public function test_pengiriman_ganda_tidak_membuat_catatan_kedua(): void
    {
        $s = $this->open();
        $this->as($this->ani)->postJson('/siswa/absensi', ['token' => $this->token($s)])->assertOk();
        $this->travel(30)->minutes();
        $this->as($this->ani)->postJson('/siswa/absensi', ['token' => $this->token($s)])->assertOk()->assertJson(['duplicate' => true, 'status' => 'hadir']);
        $this->assertSame(1, AttendanceRecord::count());
        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        DB::table('attendance_records')->insert(['session_id' => $s->id, 'student_id' => $this->ani->id, 'status' => 'hadir', 'method' => 'qr']);
    }

    public function test_qr_lama_dan_qr_palsu_ditolak(): void
    {
        $s = $this->open();
        $old = $this->token($s);
        $this->travel(45)->seconds(); // lebih dari dua putaran 20 detik
        $this->as($this->ani)->postJson('/siswa/absensi', ['token' => $old])->assertStatus(422)->assertJson(['reason' => 'token_expired']);
        $this->as($this->ani)->postJson('/siswa/absensi', ['token' => substr($this->token($s), 0, -3).'abc'])->assertStatus(422)->assertJson(['reason' => 'token_invalid']);
        $this->as($this->ani)->postJson('/siswa/absensi', ['token' => 'https://contoh.test/phishing'])->assertStatus(422)->assertJson(['reason' => 'token_invalid']);
        // Langkah waktu di masa depan juga tidak sah
        $service = app(AttendanceService::class);
        $this->as($this->ani)->postJson('/siswa/absensi', ['token' => $service->token($s, $service->step() + 5)])->assertStatus(422);
        $this->assertSame(0, AttendanceRecord::count());
    }

    public function test_token_dan_status_tidak_memuat_data_sensitif(): void
    {
        $s = $this->open();
        $this->assertDoesNotMatchRegularExpression('/Ani|Guru|MTK|100/', $this->token($s));
        $body = $this->as($this->guruA)->getJson("/guru/absensi/{$s->id}/status")->assertOk()->getContent();
        $this->assertStringNotContainsString($s->secret, $body);
    }

    public function test_sesi_belum_mulai_kedaluwarsa_atau_ditutup_menolak_absensi(): void
    {
        $s = $this->open(['starts_at' => now()->addHour()->format('Y-m-d\TH:i')]);
        $this->as($this->ani)->postJson('/siswa/absensi', ['code' => $s->code])->assertStatus(422)->assertJson(['reason' => 'session_not_started']);
        $this->travel(61)->minutes();
        $this->as($this->guruA)->post("/guru/absensi/{$s->id}/akhiri")->assertRedirect();
        $this->as($this->ani)->postJson('/siswa/absensi', ['code' => $s->code])->assertStatus(422)->assertJson(['reason' => 'session_closed']);
        $this->as($this->ani)->postJson('/siswa/absensi', ['token' => $this->token($s)])->assertStatus(422)->assertJson(['reason' => 'session_closed']);

        $s2 = $this->open();
        $this->travel(91)->minutes();
        $this->as($this->ani)->postJson('/siswa/absensi', ['code' => $s2->code])->assertStatus(422)->assertJson(['reason' => 'session_closed']);
    }

    public function test_percobaan_kode_dibatasi(): void
    {
        $s = $this->open();
        for ($i = 0; $i < 5; $i++) {
            $this->as($this->ani)->postJson('/siswa/absensi', ['code' => 'ZZZZZ'.$i])->assertStatus(422)->assertJson(['reason' => 'code_invalid']);
        }
        $this->as($this->ani)->postJson('/siswa/absensi', ['code' => $s->code])->assertStatus(429)->assertJson(['reason' => 'too_many_attempts']);
        $this->as($this->budi)->postJson('/siswa/absensi', ['code' => $s->code])->assertOk(); // batasnya per siswa
        $this->travel(6)->minutes();
        $this->as($this->ani)->postJson('/siswa/absensi', ['code' => $s->code])->assertOk();
    }

    public function test_guru_mengoreksi_dengan_alasan_dan_jejak_perubahan(): void
    {
        $s = $this->open();
        $this->as($this->ani)->postJson('/siswa/absensi', ['token' => $this->token($s)]);
        $url = "/guru/absensi/{$s->id}/siswa/{$this->ani->id}";
        $this->as($this->guruA)->put($url, ['status' => 'izin'])->assertSessionHasErrors('reason');
        $this->as($this->guruA)->put($url, ['status' => 'izin', 'reason' => 'Izin orang tua'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendance_records', ['student_id' => $this->ani->id, 'status' => 'izin', 'is_corrected' => true]);
        $log = AuditLog::where('action', 'absensi.koreksi')->sole();
        $this->assertSame(['hadir', 'izin'], $log->changes['status']);
        $this->assertSame('Izin orang tua', $log->reason);
        $this->assertSame('Guru A', $log->actor_name);
        $this->as($this->guruA)->get("/guru/absensi/{$s->id}")->assertOk()->assertSee('Hadir menjadi Izin');
    }

    public function test_jalur_manual_dan_alpa_massal(): void
    {
        $s = $this->open();
        $this->as($this->guruA)->put("/guru/absensi/{$s->id}/siswa/{$this->ani->id}", ['status' => 'hadir', 'reason' => 'Ponsel rusak']);
        $this->as($this->guruA)->post("/guru/absensi/{$s->id}/alpa")->assertSessionHas('error'); // sesi masih dibuka
        $this->as($this->guruA)->post("/guru/absensi/{$s->id}/akhiri");
        $this->as($this->guruA)->post("/guru/absensi/{$s->id}/alpa");
        $this->assertSame(['hadir', 'alpa'], AttendanceRecord::orderBy('student_id')->pluck('status')->all());
        // Siswa kelas lain tidak bisa dicatat di sesi ini
        $this->as($this->guruA)->put("/guru/absensi/{$s->id}/siswa/{$this->cici->id}", ['status' => 'hadir', 'reason' => 'Salah orang'])->assertNotFound();
    }

    public function test_guru_lain_tidak_bisa_membuka_atau_melihat_sesi(): void
    {
        $s = $this->open();
        foreach (["/guru/absensi/{$s->id}", "/guru/absensi/{$s->id}/status", "/guru/absensi/{$s->id}/csv"] as $url) {
            $this->as($this->guruB)->get($url)->assertForbidden();
        }
        $this->as($this->guruB)->post('/guru/absensi', ['course_id' => $this->course->id, 'late_minutes' => 5, 'duration_minutes' => 60])->assertForbidden();
        $this->as($this->guruB)->put("/guru/absensi/{$s->id}/siswa/{$this->ani->id}", ['status' => 'alpa', 'reason' => 'iseng saja'])->assertForbidden();
        $this->as($this->ani)->get("/guru/absensi/{$s->id}/status")->assertForbidden();
    }

    public function test_csv_aman_dari_rumus(): void
    {
        $this->ani->user->update(['name' => '=HYPERLINK("http://jahat")']);
        $s = $this->open();
        $csv = $this->as($this->guruA)->get("/guru/absensi/{$s->id}/csv")->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('Belum tercatat', $csv);
    }
}
