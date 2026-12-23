<?php

namespace App\Console\Commands;

use App\Models\AcademicTerm;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\ExamService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class LoadTestData extends Command
{
    protected $signature = 'educlass:data-uji-beban {--siswa=300} {--soal=40}';

    protected $description = 'Membuat kelas, siswa, dan ujian sementara untuk uji beban (jangan dijalankan di basis data sekolah)';

    public function handle(ExamService $service): int
    {
        if (app()->isProduction()) {
            $this->error('Ditolak: APP_ENV=production. Jalankan di server staging dengan basis data terpisah.');

            return self::FAILURE;
        }
        $term = AcademicTerm::current() ?? AcademicTerm::create(['name' => 'Uji beban', 'starts_on' => now()->subMonth(), 'ends_on' => now()->addMonth(), 'is_active' => true]);
        $hash = Hash::make('beban12345');
        $make = function (string $username, string $role) use ($hash) {
            $u = new User(['name' => ucfirst($username), 'username' => $username, 'role' => $role, 'is_active' => true]);
            $u->setRawAttributes($u->getAttributes() + ['password' => $hash]);
            $u->save();

            return $u;
        };
        $teacher = $make('beban.guru', 'teacher')->teacher()->create([]);
        $subject = Subject::firstOrCreate(['code' => 'BEBAN'], ['name' => 'Uji beban']);
        $class = Classroom::create(['academic_term_id' => $term->id, 'name' => 'UJI BEBAN', 'grade_level' => 10]);
        $course = Course::create(['class_id' => $class->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id]);
        for ($i = 1; $i <= (int) $this->option('siswa'); $i++) {
            $student = Student::create(['user_id' => $make('beban'.$i, 'student')->id, 'nis' => 'BEBAN'.$i]);
            Enrollment::create(['class_id' => $class->id, 'student_id' => $student->id]);
        }
        $ids = [];
        for ($i = 1; $i <= (int) $this->option('soal'); $i++) {
            $q = Question::create(['teacher_id' => $teacher->id, 'subject_id' => $subject->id, 'type' => $i % 20 === 0 ? 'esai' : 'pilihan', 'body' => "Soal uji beban nomor {$i}. ".str_repeat('Teks soal yang cukup panjang. ', 6), 'points' => 1]);
            if ($q->type === 'pilihan') {
                foreach (range(1, 5) as $p) {
                    $q->options()->create(['position' => $p, 'body' => "Pilihan {$p} untuk soal {$i}", 'is_correct' => $p === 1]);
                }
            }
            $ids[] = $q->id;
        }
        $exam = Exam::create(['teacher_id' => $teacher->id, 'subject_id' => $subject->id, 'title' => 'Uji beban', 'starts_at' => now()->subMinute(), 'ends_at' => now()->addHours(3), 'duration_minutes' => 90, 'max_attempts' => 5, 'shuffle_questions' => true, 'shuffle_options' => true]);
        $exam->courses()->attach($course);
        $service->addQuestions($exam, $ids);
        $service->publish($exam->fresh());
        $this->info("Siap. Jalankan: node tests/beban/ujian.mjs http://alamat-server {$exam->id} {$this->option('siswa')}");

        return self::SUCCESS;
    }
}
