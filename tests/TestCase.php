<?php

namespace Tests;

use App\Models\AcademicTerm;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ExamService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $world = true;

    protected Course $course;      // Matematika X-1, guru A

    protected Course $otherCourse; // Fisika X-2, guru B

    protected Student $ani;        // X-1

    protected Student $budi;       // X-1

    protected Student $cici;       // X-2

    protected Teacher $guruA;

    protected Teacher $guruB;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Cache::flush();
        if (! $this->world) {
            return;
        }
        $this->travelTo(now()->setDate(2026, 9, 14)->setTime(8, 0)); // Senin

        $this->admin = $this->makeUser('admin', 'Admin');
        $this->guruA = $this->makeUser('teacher', 'Guru A')->teacher()->create(['nip' => '1']);
        $this->guruB = $this->makeUser('teacher', 'Guru B')->teacher()->create(['nip' => '2']);
        [$this->ani, $this->budi, $this->cici] = collect(['Ani', 'Budi', 'Cici'])->map(fn ($n, $i) => $this->makeUser('student', $n)->student()->create(['nis' => (string) (100 + $i)]))->all();

        $term = AcademicTerm::create(['name' => '2026/2027 Ganjil', 'starts_on' => '2026-07-01', 'ends_on' => '2026-12-31', 'is_active' => true]);
        $x1 = Classroom::create(['academic_term_id' => $term->id, 'name' => 'X-1', 'grade_level' => 10]);
        $x2 = Classroom::create(['academic_term_id' => $term->id, 'name' => 'X-2', 'grade_level' => 10]);
        foreach ([[$x1, $this->ani], [$x1, $this->budi], [$x2, $this->cici]] as [$c, $s]) {
            Enrollment::create(['class_id' => $c->id, 'student_id' => $s->id]);
        }
        $mtk = Subject::create(['code' => 'MTK', 'name' => 'Matematika']);
        $fis = Subject::create(['code' => 'FIS', 'name' => 'Fisika']);
        $this->course = Course::create(['class_id' => $x1->id, 'subject_id' => $mtk->id, 'teacher_id' => $this->guruA->id]);
        $this->otherCourse = Course::create(['class_id' => $x2->id, 'subject_id' => $fis->id, 'teacher_id' => $this->guruB->id]);
    }

    protected function makeUser(string $role, string $name): User
    {
        return User::create(['name' => $name, 'username' => strtolower(str_replace(' ', '.', $name)), 'email' => strtolower(str_replace(' ', '', $name)).'@contoh.test', 'role' => $role, 'password' => 'rahasia123', 'is_active' => true]);
    }

    /** Masuk sebagai siswa/guru/admin lewat permintaan HTTP sungguhan berikutnya. */
    protected function as(Student|Teacher|User $who): static
    {
        $this->flushSession(); // setiap orang punya sesi sendiri, seperti di perangkat berbeda

        return $this->actingAs(($who instanceof User ? $who : $who->user)->fresh());
    }

    protected function pdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n".str_repeat('isi ', 200));
    }

    /** Ujian 2 pilihan ganda (1 poin) + 1 esai (2 poin), dibuka sekarang selama 2 jam, durasi 60 menit. */
    protected function makeExam(array $attributes = [], bool $publish = true, bool $essay = true): Exam
    {
        $exam = Exam::create($attributes + ['teacher_id' => $this->guruA->id, 'subject_id' => $this->course->subject_id, 'title' => 'Ulangan', 'starts_at' => now(), 'ends_at' => now()->addHours(2), 'duration_minutes' => 60, 'max_attempts' => 1]);
        $exam->courses()->attach($this->course);
        $ids = [];
        foreach (['Satu', 'Dua'] as $body) {
            $q = Question::create(['teacher_id' => $this->guruA->id, 'subject_id' => $this->course->subject_id, 'type' => 'pilihan', 'body' => $body, 'explanation' => 'RAHASIA-PEMBAHASAN', 'points' => 1]);
            foreach (['benar', 'salah', 'salah juga'] as $i => $o) {
                $q->options()->create(['position' => $i + 1, 'body' => "$body $o", 'is_correct' => $i === 0]);
            }
            $ids[] = $q->id;
        }
        if ($essay) {
            $ids[] = Question::create(['teacher_id' => $this->guruA->id, 'subject_id' => $this->course->subject_id, 'type' => 'esai', 'body' => 'Jelaskan', 'points' => 2])->id;
        }
        $service = app(ExamService::class);
        $service->addQuestions($exam, $ids);
        if ($publish) {
            $service->publish($exam->fresh());
        }

        return $exam->fresh();
    }

    /** @return array{0: array, 1: array, 2: ?array} jawaban benar soal 1, salah soal 2, esai */
    protected function answersFor(Exam $exam, int $rev = 1): array
    {
        $q = $exam->questions()->with('options')->get();

        return array_values(array_filter([
            ['q' => $q[0]->id, 'option' => $q[0]->options[0]->id, 'rev' => $rev],
            ['q' => $q[1]->id, 'option' => $q[1]->options[1]->id, 'rev' => $rev],
            isset($q[2]) ? ['q' => $q[2]->id, 'text' => 'Karena begitu.', 'rev' => $rev] : null,
        ]));
    }
}
