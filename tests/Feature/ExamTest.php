<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Services\ExamService;
use Tests\TestCase;

/** PRD 4.3 — CBT */
class ExamTest extends TestCase
{
    private function begin($who, Exam $exam): ExamAttempt
    {
        $this->as($who)->post("/siswa/ujian/{$exam->id}/mulai", ['agree' => 1])->assertSessionHasNoErrors();

        return ExamAttempt::where('student_id', $who->id)->latest('id')->firstOrFail();
    }

    private function save($who, ExamAttempt $t, array $answers)
    {
        return $this->as($who)->postJson("/siswa/percobaan/{$t->id}/simpan", ['answers' => $answers]);
    }

    private function send($who, ExamAttempt $t, array $answers = [])
    {
        return $this->as($who)->postJson("/siswa/percobaan/{$t->id}/kirim", ['answers' => $answers]);
    }

    public function test_siswa_yang_tidak_dijadwalkan_tidak_dapat_memulai(): void
    {
        $exam = $this->makeExam();
        $this->as($this->cici)->get("/siswa/ujian/{$exam->id}")->assertForbidden();
        $this->as($this->cici)->post("/siswa/ujian/{$exam->id}/mulai", ['agree' => 1])->assertForbidden();
        $draft = $this->makeExam([], false);
        $this->as($this->ani)->post("/siswa/ujian/{$draft->id}/mulai", ['agree' => 1])->assertForbidden();
        $later = $this->makeExam(['starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2)]);
        $this->as($this->ani)->post("/siswa/ujian/{$later->id}/mulai", ['agree' => 1])->assertSessionHas('error');
        $this->assertSame(0, ExamAttempt::count());
    }

    public function test_kunci_dan_pembahasan_tidak_pernah_dikirim_selama_ujian(): void
    {
        $exam = $this->makeExam(['show_review' => true]);
        $t = $this->begin($this->ani, $exam);
        $html = $this->as($this->ani)->get("/siswa/percobaan/{$t->id}")->assertOk()->getContent();
        $this->assertStringContainsString('Satu benar', $html);
        $this->assertStringNotContainsString('is_correct', $html);
        $this->assertStringNotContainsString('RAHASIA-PEMBAHASAN', $html);
        $body = $this->save($this->ani, $t, $this->answersFor($exam))->assertOk()->getContent();
        $this->assertStringNotContainsString('correct', $body);
        $this->as($this->ani)->get("/siswa/percobaan/{$t->id}/hasil")->assertNotFound();
    }

    public function test_batas_waktu_adalah_yang_lebih_awal(): void
    {
        $exam = $this->makeExam();
        $t = $this->begin($this->ani, $exam);
        $this->assertTrue($t->deadline_at->eq(now()->addMinutes(60)));
        $this->travel(90)->minutes();
        $late = $this->begin($this->budi, $exam);
        $this->assertTrue($late->deadline_at->eq($exam->ends_at));
    }

    public function test_server_menolak_setelah_batas_waktu_dan_menilai_jawaban_tersimpan(): void
    {
        $exam = $this->makeExam([], true, false);
        $t = $this->begin($this->ani, $exam);
        [$right, $wrong] = $this->answersFor($exam);
        $this->save($this->ani, $t, [$right])->assertOk();
        $this->travel(60)->minutes();
        $this->save($this->ani, $t, [$wrong])->assertStatus(409)->assertJson(['reason' => 'time_over']);
        $t->refresh();
        $this->assertSame('waktu_habis', $t->status);
        $this->assertEquals(50, $t->score);
        $this->assertTrue($t->finished_at->eq($t->deadline_at));
        $this->assertNull(ExamAnswer::where('exam_question_id', $wrong['q'])->sole()->option_id);
        // Kirim terlambat dengan jawaban susupan juga tidak mengubah apa pun
        $this->send($this->ani, $t, [['q' => $wrong['q'], 'option' => $wrong['option'], 'rev' => 9]])->assertOk();
        $this->assertNull(ExamAnswer::where('exam_question_id', $wrong['q'])->sole()->option_id);
    }

    public function test_percobaan_ditutup_walau_perangkat_mati(): void
    {
        $exam = $this->makeExam([], true, false);
        $t = $this->begin($this->ani, $exam);
        $this->save($this->ani, $t, [$this->answersFor($exam)[0]]);
        $this->travel(61)->minutes();
        $this->artisan('educlass:tutup-ujian')->assertSuccessful();
        $this->assertSame('waktu_habis', $t->fresh()->status);
        $this->assertEquals(50, $t->fresh()->score);
    }

    public function test_jawaban_pulih_setelah_reload_tanpa_mengulang_timer(): void
    {
        $exam = $this->makeExam(['shuffle_questions' => true, 'shuffle_options' => true]);
        $t = $this->begin($this->ani, $exam);
        $this->save($this->ani, $t, $this->answersFor($exam));
        $read = function () use ($t) {
            preg_match('#id="exam-data">(.*?)</script>#s', $this->as($this->ani)->get("/siswa/percobaan/{$t->id}")->getContent(), $m);

            return json_decode($m[1], true);
        };
        $first = $read();
        $this->travel(20)->minutes();
        $again = $this->begin($this->ani, $exam); // menekan Mulai lagi mengembalikan percobaan yang sama
        $this->assertSame($t->id, $again->id);
        $second = $read();
        $this->assertSame($first['deadline'], $second['deadline']);
        $this->assertSame($first['questions'], $second['questions']); // urutan acak dan jawaban tetap
        $this->assertContains('Karena begitu.', array_column(array_column($second['questions'], 'answer'), 'text'));
    }

    public function test_percobaan_terkirim_tidak_dapat_diubah_dan_kirim_ulang_idempoten(): void
    {
        $exam = $this->makeExam();
        $t = $this->begin($this->ani, $exam);
        $this->send($this->ani, $t, $this->answersFor($exam))->assertOk()->assertJson(['status' => 'dikirim']);
        $this->send($this->ani, $t, $this->answersFor($exam, 9))->assertOk();
        $this->save($this->ani, $t, $this->answersFor($exam, 9))->assertStatus(409)->assertJson(['reason' => 'already_finished']);
        $this->as($this->ani)->post("/siswa/ujian/{$exam->id}/mulai", ['agree' => 1])->assertSessionHas('error');
        $this->assertSame(1, ExamAttempt::count());
        $this->assertSame(3, ExamAnswer::count());
        $this->assertSame(1, \DB::table('metric_events')->where('name', 'exam.submit')->count());
    }

    public function test_jawaban_lama_tidak_menimpa_yang_baru(): void
    {
        $exam = $this->makeExam();
        $t = $this->begin($this->ani, $exam);
        [$a] = $this->answersFor($exam);
        $other = $exam->questions()->first()->options[2]->id;
        $this->save($this->ani, $t, [['option' => $other, 'rev' => 5] + $a])->assertOk()->assertJsonPath("saved.{$a['q']}", 5);
        $this->save($this->ani, $t, [['rev' => 3] + $a])->assertOk()->assertJsonPath("stale.{$a['q']}.rev", 5);
        $this->assertSame($other, ExamAnswer::sole()->option_id);
        $this->save($this->ani, $t, [['option' => $other, 'rev' => 5] + $a])->assertOk()->assertJsonPath("saved.{$a['q']}", 5); // kirim ulang identik
    }

    public function test_jawaban_untuk_soal_atau_pilihan_asing_ditolak(): void
    {
        $exam = $this->makeExam();
        $foreign = $this->makeExam(['title' => 'Lain']);
        $t = $this->begin($this->ani, $exam);
        [$a, $b] = $this->answersFor($exam);
        $this->save($this->ani, $t, $this->answersFor($foreign))->assertStatus(422);
        $this->save($this->ani, $t, [['option' => $b['option']] + $a])->assertStatus(422);
        $this->save($this->budi, $t, [$a])->assertForbidden();
        $this->send($this->budi, $t)->assertForbidden();
        $this->as($this->budi)->get("/siswa/percobaan/{$t->id}")->assertForbidden();
        $this->assertSame(0, ExamAnswer::count());
    }

    public function test_esai_belum_final_sampai_diperiksa_dan_hasil_menunggu_publikasi(): void
    {
        $exam = $this->makeExam(['show_review' => true]);
        $t = $this->begin($this->ani, $exam);
        $this->send($this->ani, $t, $this->answersFor($exam));
        $t->refresh();
        $this->assertFalse($t->is_graded);
        $this->assertNull($t->score);
        $this->assertEquals(1, $t->points_earned);

        $this->travel(3)->hours();
        $this->as($this->guruA)->post("/guru/ujian/{$exam->id}/hasil")->assertSessionHas('error'); // esai belum diperiksa
        $essay = ExamAnswer::whereNull('graded_at')->sole();
        $this->as($this->guruA)->put("/guru/percobaan/{$t->id}", ['grades' => [$essay->id => ['points' => 3]]])->assertSessionHas('error'); // melebihi bobot
        $this->as($this->guruA)->put("/guru/percobaan/{$t->id}", ['grades' => [$essay->id => ['points' => 1.5, 'feedback' => 'Hampir']]])->assertSessionHasNoErrors();
        $this->assertEquals(62.5, $t->fresh()->score); // (1 + 0 + 1,5) / 4
        $this->as($this->ani)->get("/siswa/ujian/{$exam->id}")->assertDontSee('62,5')->assertSee('Menunggu hasil');
        $this->as($this->ani)->get("/siswa/percobaan/{$t->id}/hasil")->assertNotFound();

        $this->as($this->guruA)->post("/guru/ujian/{$exam->id}/hasil")->assertSessionHas('ok');
        $this->as($this->ani)->get("/siswa/percobaan/{$t->id}/hasil")->assertOk()->assertSee('62,5')->assertSee('RAHASIA-PEMBAHASAN');
        $this->as($this->budi)->get("/siswa/percobaan/{$t->id}/hasil")->assertForbidden();
    }

    public function test_pembahasan_hanya_tampil_bila_diizinkan(): void
    {
        $exam = $this->makeExam(['show_review' => false], true, false);
        $t = $this->begin($this->ani, $exam);
        $this->send($this->ani, $t, $this->answersFor($exam));
        $this->travel(3)->hours();
        app(ExamService::class)->publishResults($exam->fresh());
        $this->as($this->ani)->get("/siswa/percobaan/{$t->id}/hasil")->assertOk()->assertDontSee('RAHASIA-PEMBAHASAN')->assertDontSee('Kunci');
    }

    public function test_perubahan_bank_soal_tidak_mengubah_ujian(): void
    {
        $exam = $this->makeExam();
        $t = $this->begin($this->ani, $exam);
        $bank = Question::where('body', 'Satu')->sole();
        $this->as($this->guruA)->put("/guru/bank-soal/{$bank->id}", ['subject_id' => $bank->subject_id, 'type' => 'pilihan', 'body' => 'SUDAH DIGANTI', 'points' => 9, 'options' => ['x', 'y'], 'correct' => 1])->assertSessionHasNoErrors();
        $this->as($this->guruA)->delete("/guru/bank-soal/{$bank->id}");
        $this->as($this->ani)->get("/siswa/percobaan/{$t->id}")->assertSee('Satu benar')->assertDontSee('SUDAH DIGANTI');
        $q = $exam->questions()->first();
        $this->as($this->guruA)->put("/guru/ujian/{$exam->id}/soal/{$q->id}", ['do' => 'refresh'])->assertSessionHas('error');
        $this->as($this->guruA)->put("/guru/ujian/{$exam->id}/soal/{$q->id}", ['do' => 'remove'])->assertSessionHas('error');
        $this->as($this->guruA)->get("/guru/ujian/{$exam->id}/ubah")->assertSessionHas('error');
        $this->send($this->ani, $t, $this->answersFor($exam));
        $this->assertEquals(4, $t->fresh()->points_total);
    }

    public function test_susulan_dan_pemulihan(): void
    {
        $exam = $this->makeExam([], true, false);
        $t = $this->begin($this->ani, $exam);
        $this->save($this->ani, $t, [$this->answersFor($exam)[0]]);
        $this->travel(3)->hours();
        $slot = fn ($student, $kind, $reason = 'Listrik padam di sekolah') => $this->as($this->guruA)->post("/guru/ujian/{$exam->id}/susulan", ['student_id' => $student->id, 'kind' => $kind, 'starts_at' => now()->format('Y-m-d\TH:i'), 'ends_at' => now()->addHour()->format('Y-m-d\TH:i'), 'duration_minutes' => 30, 'reason' => $reason]);

        $slot($this->ani, 'pemulihan', '')->assertSessionHasErrors('reason');
        $slot($this->budi, 'pemulihan')->assertSessionHas('error'); // tidak punya percobaan yang terhenti
        $slot($this->ani, 'pemulihan')->assertSessionHas('ok');
        $slot($this->budi, 'susulan')->assertSessionHas('ok');

        $new = $this->begin($this->ani, $exam);
        $this->assertSame([2, 'pemulihan'], [$new->attempt_no, $new->kind]);
        $this->assertSame($t->question_order, $new->question_order);
        $this->assertSame(1, $new->answers()->count()); // jawaban tersimpan ikut terbawa
        $this->assertTrue($new->deadline_at->eq(now()->addMinutes(30)));
        $second = $exam->questions()->with('options')->get()[1];
        $this->send($this->ani, $new, [['q' => $second->id, 'option' => $second->options[0]->id, 'rev' => 1]]);
        $this->assertEquals(100, $new->fresh()->score);
        $this->assertEquals(50, $t->fresh()->score); // percobaan lama tidak berubah

        $this->as($this->guruA)->post("/guru/ujian/{$exam->id}/hasil")->assertSessionHas('error'); // Budi masih punya susulan
        $this->assertSame('susulan', $this->begin($this->budi, $exam)->kind);
        $this->assertDatabaseHas('audit_logs', ['action' => 'ujian.jadwal_ulang', 'reason' => 'Listrik padam di sekolah']);
    }

    public function test_guru_lain_dan_admin_tidak_bisa_membaca_jawaban_tanpa_wewenang(): void
    {
        $exam = $this->makeExam();
        $t = $this->begin($this->ani, $exam);
        $this->send($this->ani, $t, $this->answersFor($exam));
        $this->as($this->guruB)->get("/guru/ujian/{$exam->id}")->assertForbidden();
        $this->as($this->guruB)->get("/guru/percobaan/{$t->id}")->assertForbidden();
        $this->as($this->admin)->get("/admin/percobaan/{$t->id}")->assertForbidden();
        $this->as($this->admin)->get("/admin/ujian/{$exam->id}/jawaban")->assertForbidden();
        $this->as($this->admin)->get('/admin/ujian')->assertOk()->assertDontSee('Karena begitu.');
        $this->as($this->admin)->post("/guru/ujian/{$exam->id}/akses", ['user_id' => $this->admin->id, 'reason' => 'ingin tahu', 'days' => 7])->assertForbidden();

        $this->as($this->guruA)->post("/guru/ujian/{$exam->id}/akses", ['user_id' => $this->admin->id, 'reason' => 'Sengketa nilai', 'days' => 2])->assertSessionHasNoErrors();
        $this->as($this->admin)->get("/admin/percobaan/{$t->id}")->assertOk()->assertSee('Karena begitu.');
        $this->assertDatabaseHas('audit_logs', ['action' => 'ujian.baca_jawaban', 'user_id' => $this->admin->id]);
        $this->travel(3)->days();
        $this->as($this->admin)->get("/admin/percobaan/{$t->id}")->assertForbidden();
    }

    public function test_ujian_tidak_bisa_dijadwalkan_bila_belum_lengkap(): void
    {
        $exam = Exam::create(['teacher_id' => $this->guruA->id, 'subject_id' => $this->course->subject_id, 'title' => 'Kosong', 'starts_at' => now(), 'ends_at' => now()->addHour(), 'duration_minutes' => 30]);
        $this->as($this->guruA)->post("/guru/ujian/{$exam->id}/jadwalkan")->assertSessionHas('error');
        $this->assertNull($exam->fresh()->published_at);
        $this->as($this->guruA)->post('/guru/ujian', ['title' => 'x', 'course_ids' => [$this->otherCourse->id], 'starts_at' => now()->toDateTimeString(), 'ends_at' => now()->addHour()->toDateTimeString(), 'duration_minutes' => 30, 'max_attempts' => 1])->assertSessionHasErrors('course_ids');
        $this->as($this->guruA)->post('/guru/bank-soal', ['subject_id' => $this->course->subject_id, 'type' => 'pilihan', 'body' => 'x', 'points' => 1, 'options' => ['a', '', ''], 'correct' => 0])->assertSessionHasErrors('options');
    }
}
