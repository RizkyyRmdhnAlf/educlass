<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\Classroom;
use App\Models\ClassSchedule;
use App\Models\Course;
use App\Models\ExamPeriod;
use App\Support\Settings;
use Tests\TestCase;

/** PRD 3 dan 5 — data akademik, laporan */
class AdminTest extends TestCase
{
    public function test_menyiapkan_semester_kelas_mapel_dan_penugasan(): void
    {
        $this->as($this->admin);
        $this->post('/admin/semester', ['name' => '2026/2027 Genap', 'starts_on' => '2027-01-04', 'ends_on' => '2027-06-20'])->assertSessionHasNoErrors();
        $term = AcademicTerm::where('name', '2026/2027 Genap')->sole();
        $this->assertFalse((bool) $term->is_active);
        $this->post("/admin/semester/{$term->id}/aktifkan");
        $this->assertSame([$term->id], AcademicTerm::where('is_active', true)->pluck('id')->all());

        $this->post('/admin/mapel', ['code' => 'kim', 'name' => 'Kimia'])->assertSessionHasNoErrors();
        $this->post('/admin/mapel', ['code' => 'KIM', 'name' => 'Kimia lagi'])->assertSessionHasErrors('code');
        $this->post('/admin/kelas', ['academic_term_id' => $term->id, 'name' => 'X-1', 'grade_level' => 10])->assertSessionHasNoErrors(); // nama sama, semester beda
        $class = Classroom::where('academic_term_id', $term->id)->sole();
        $this->post("/admin/kelas/{$class->id}/siswa", ['students' => [$this->ani->id]]);
        $this->assertSame(1, $class->students()->count());

        $this->post('/admin/penugasan', ['class_id' => $class->id, 'subject_id' => \App\Models\Subject::where('code', 'KIM')->value('id'), 'teacher_id' => $this->guruB->id])->assertSessionHasNoErrors();
        $course = Course::where('class_id', $class->id)->sole();
        $this->post("/admin/kelas/{$class->id}/jadwal", ['course_id' => $course->id, 'weekday' => 1, 'starts' => '07:15', 'ends' => '08:45'])->assertSessionHasNoErrors();
        $this->post("/admin/kelas/{$class->id}/jadwal", ['course_id' => $course->id, 'weekday' => 1, 'starts' => '08:00', 'ends' => '09:00'])->assertSessionHas('error');
        $this->assertSame(1, ClassSchedule::count());
    }

    public function test_data_yang_dipakai_tidak_bisa_dihapus(): void
    {
        $this->course->materials()->create(['title' => 'x']);
        $this->as($this->admin)->delete("/admin/penugasan/{$this->course->id}")->assertSessionHas('error');
        $this->delete("/admin/mapel/{$this->course->subject_id}")->assertSessionHas('error');
        $this->delete("/admin/kelas/{$this->course->class_id}")->assertSessionHas('error');
        $this->assertNotNull($this->course->fresh());
    }

    public function test_periode_ujian_membatasi_jadwal(): void
    {
        $period = ExamPeriod::create(['academic_term_id' => AcademicTerm::current()->id, 'name' => 'PTS', 'starts_at' => now()->addDays(5), 'ends_at' => now()->addDays(10)]);
        $exam = $this->makeExam(['exam_period_id' => $period->id], false);
        $this->as($this->guruA)->post("/guru/ujian/{$exam->id}/jadwalkan")->assertSessionHas('error');
        Settings::put(['exam_require_period' => 1]);
        $free = $this->makeExam([], false);
        $this->as($this->guruA)->post("/guru/ujian/{$free->id}/jadwalkan")->assertSessionHas('error');
        $free->update(['exam_period_id' => $period->id, 'starts_at' => now()->addDays(6), 'ends_at' => now()->addDays(6)->addHour()]);
        $this->as($this->guruA)->post("/guru/ujian/{$free->id}/jadwalkan")->assertSessionHas('ok');
    }
}
