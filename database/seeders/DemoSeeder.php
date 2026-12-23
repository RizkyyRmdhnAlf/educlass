<?php

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\AppNotification;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamPeriod;
use App\Models\Question;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\ExamService;
use App\Services\SubmissionService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Data contoh fiktif. Waktu kejadian dihitung dari hari ini supaya demo selalu terasa berjalan. */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'belajar123';

    /** Akun untuk tombol demo di halaman login: username => [peran, ikon]. */
    public const ACCOUNTS = ['siswa' => ['Siswa', 'user'], 'guru' => ['Guru', 'book'], 'admin' => ['Admin', 'shield']];

    private string $hash;

    private array $courses = [];

    public function run(): void
    {
        mt_srand(2026);
        $this->hash = Hash::make(self::PASSWORD);
        $now = Carbon::now()->startOfMinute();

        $this->people($now);
        auth()->setUser(User::where('username', 'guru')->sole()); // pelaku di log audit
        $this->content($now);
        $this->attendance($now);
        $this->exams($now);
        Carbon::setTestNow();
        AppNotification::where('created_at', '<', $now->copy()->subDays(2))->update(['read_at' => $now]);
    }

    private function user(string $name, string $username, string $role): User
    {
        $user = new User(['name' => $name, 'username' => $username, 'role' => $role, 'is_active' => true]);
        $user->setRawAttributes($user->getAttributes() + ['password' => $this->hash]);
        $user->save();

        return $user;
    }

    private function people(Carbon $now): void
    {
        $this->user('Ratna Widyastuti', 'admin', 'admin');

        [$name, $start, $end] = $now->month >= 7
            ? [$now->year.'/'.($now->year + 1).' Ganjil', $now->copy()->setDate($now->year, 7, 1), $now->copy()->setDate($now->year, 12, 31)]
            : [($now->year - 1).'/'.$now->year.' Genap', $now->copy()->setDate($now->year, 1, 1), $now->copy()->setDate($now->year, 6, 30)];
        $term = AcademicTerm::create(['name' => $name, 'starts_on' => $start->toDateString(), 'ends_on' => $end->toDateString(), 'is_active' => true]);
        ExamPeriod::create(['academic_term_id' => $term->id, 'name' => 'Penilaian Akhir Semester', 'starts_at' => $now->copy()->subDays(3)->startOfDay(), 'ends_at' => $now->copy()->addDays(9)->endOfDay()->startOfMinute()]);

        $subjects = collect(['MTK' => 'Matematika', 'BIN' => 'Bahasa Indonesia', 'FIS' => 'Fisika', 'SEJ' => 'Sejarah', 'BIG' => 'Bahasa Inggris'])->map(fn ($n, $c) => Subject::create(['code' => $c, 'name' => $n]));
        $teachers = collect(['MTK' => ['Hendra Gunawan', 'guru'], 'BIN' => ['Sri Mulyaningsih', 'sri.mulyaningsih'], 'FIS' => ['Agus Prasetya', 'agus.prasetya'], 'SEJ' => ['Dewi Kartikasari', 'dewi.kartikasari'], 'BIG' => ['Yohana Sitorus', 'yohana.sitorus']])
            ->map(fn ($t, $c) => $this->user($t[0], $t[1], 'teacher')->teacher()->create(['nip' => '1985'.str_pad((string) crc32($c), 14, '0', STR_PAD_LEFT)]));

        $names = ['Anisa Rahmawati', 'Bagas Saputra', 'Citra Lestari', 'Daffa Ramadhan', 'Elisabet Siregar', 'Farhan Maulana', 'Gita Permatasari', 'Hafiz Nugroho', 'Intan Puspita', 'Joko Susilo', 'Kirana Dewanti', 'Lukman Hakim', 'Made Wirawan', 'Nadia Safitri', 'Oktavianus Tandi', 'Putri Handayani', 'Rizky Firmansyah', 'Salsabila Azzahra', 'Teguh Wicaksono', 'Vania Kristanti',
            'Aditya Pratama', 'Bella Anggraini', 'Cahyo Purnomo', 'Dinda Maharani', 'Erlangga Yudha', 'Fitri Wulandari', 'Galih Setiawan', 'Hana Melati', 'Irfan Kurniawan', 'Jessica Halim', 'Komang Ayu', 'Laras Sekarwangi', 'Muhammad Ilham', 'Nabila Zahra', 'Pandu Wijaya', 'Rahma Aulia', 'Satria Bimantara', 'Tiara Oktaviani',
            'Wahyu Hidayat', 'Yuni Astuti', 'Zaki Mubarak', 'Amelia Tan', 'Bramantyo Adi', 'Clara Manurung', 'Dimas Aryanto', 'Eka Suryani', 'Felicia Wongso', 'Gilang Permana', 'Husna Amalia', 'Ivan Simanjuntak', 'Julia Paramita', 'Krisna Bayu', 'Lestari Ningrum', 'Naufal Akbar'];
        $sizes = ['X-1' => [10, 20], 'X-2' => [10, 18], 'XI-1' => [11, 16]];
        $n = 0;
        foreach ($sizes as $className => [$grade, $size]) {
            $class = Classroom::create(['academic_term_id' => $term->id, 'name' => $className, 'grade_level' => $grade, 'homeroom_teacher_id' => $teachers->values()[count($this->courses) % 5]->id]);
            for ($i = 0; $i < $size; $i++, $n++) {
                $user = $this->user($names[$n], $n === 0 ? 'siswa' : Str::slug($names[$n], '.'), 'student');
                $student = $user->student()->create(['nis' => (string) (260100 + $n + 1)]);
                Enrollment::create(['class_id' => $class->id, 'student_id' => $student->id]);
            }
            foreach ($subjects as $code => $subject) {
                $this->courses["$code $className"] = Course::create(['class_id' => $class->id, 'subject_id' => $subject->id, 'teacher_id' => $teachers[$code]->id]);
            }
        }

        $slots = [['07:15', '08:45'], ['08:45', '10:15'], ['10:30', '12:00'], ['13:00', '14:30']];
        $codes = ['MTK', 'BIN', 'FIS', 'SEJ', 'BIG'];
        foreach (array_keys($sizes) as $c => $className) {
            for ($day = 1; $day <= 5; $day++) {
                foreach ([0, 1, 2] as $s) {
                    $code = $codes[($day * 2 + $s + $c) % 5];
                    $this->courses["$code $className"]->schedules()->create(['weekday' => $day, 'starts' => $slots[$s][0], 'ends' => $slots[$s][1], 'room' => 'Ruang '.($c + 1).'0'.($s + 1)]);
                }
            }
        }
    }

    private function at(Carbon $time): void
    {
        Carbon::setTestNow($time);
    }

    private function content(Carbon $now): void
    {
        $x1 = $this->courses['MTK X-1'];
        $file = function ($owner, string $name, array $lines) {
            $path = 'lampiran/demo/'.Str::random(20).'.pdf';
            Storage::disk('local')->put($path, $this->pdf($lines));
            $owner->attachments()->create(['path' => $path, 'name' => $name, 'mime' => 'application/pdf', 'size' => Storage::disk('local')->size($path), 'uploaded_by' => $this->courses['MTK X-1']->teacher->user_id]);
        };

        $this->at($now->copy()->subDays(20)->setTime(7, 30));
        $m = $x1->materials()->create(['title' => 'Bentuk umum dan grafik fungsi kuadrat', 'published_at' => now(), 'body' => "Fungsi kuadrat ditulis f(x) = ax² + bx + c dengan a ≠ 0.\n\nTiga hal yang perlu dikuasai:\n1. Tanda a menentukan arah parabola: a > 0 terbuka ke atas, a < 0 terbuka ke bawah.\n2. Sumbu simetri berada di x = -b/2a.\n3. Diskriminan D = b² - 4ac menentukan jumlah titik potong dengan sumbu X."]);
        $file($m, 'Ringkasan fungsi kuadrat.pdf', ['Ringkasan: Fungsi Kuadrat', '', 'Bentuk umum: f(x) = ax^2 + bx + c, a tidak nol', 'Sumbu simetri: x = -b / (2a)', 'Nilai puncak: y = -D / (4a)', 'Diskriminan: D = b^2 - 4ac', '', 'D > 0: dua titik potong', 'D = 0: menyinggung sumbu X', 'D < 0: tidak memotong sumbu X']);
        $this->at($now->copy()->subDays(9)->setTime(10, 5));
        $x1->materials()->create(['title' => 'Menentukan titik puncak dari tiga bentuk persamaan', 'published_at' => now(), 'link' => 'https://id.wikipedia.org/wiki/Fungsi_kuadrat', 'body' => 'Bandingkan bentuk umum, bentuk faktor, dan bentuk puncak. Catat bentuk mana yang paling cepat untuk soal yang diketahui titik puncaknya.']);
        $x1->materials()->create(['title' => 'Latihan tambahan (masih disusun)', 'published_at' => null, 'body' => 'Draf. Belum selesai.']);
        $this->courses['BIN X-1']->materials()->create(['title' => 'Struktur teks laporan hasil observasi', 'published_at' => now(), 'body' => 'Teks laporan hasil observasi terdiri atas pernyataan umum, deskripsi bagian, dan deskripsi manfaat.']);
        $this->courses['FIS X-1']->materials()->create(['title' => 'Besaran, satuan, dan angka penting', 'published_at' => now(), 'body' => 'Siapkan jangka sorong untuk praktikum pekan depan.']);
        $this->courses['SEJ X-1']->announcements()->create(['title' => 'Kunjungan museum dipindah ke bulan depan', 'body' => 'Surat izin orang tua tetap dikumpulkan ke ketua kelas paling lambat Jumat.', 'published_at' => $now->copy()->subDays(2)]);
        $x1->announcements()->create(['title' => 'Bawa kertas milimeter blok', 'body' => 'Pertemuan berikutnya kita menggambar grafik fungsi kuadrat. Satu lembar per siswa.', 'published_at' => $now->copy()->subDay()]);

        $students = $x1->roster();
        $service = app(SubmissionService::class);

        // Tugas yang sudah dinilai dan terbit
        $this->at($now->copy()->subDays(16)->setTime(9, 0));
        $a = $x1->assignments()->create(['title' => 'Latihan 1: Sumbu simetri dan titik puncak', 'instructions' => "Kerjakan lima soal di buku paket halaman 42.\nTulis langkahnya, bukan hanya jawaban akhir.", 'due_at' => now()->addDays(5)->setTime(21, 0), 'weight' => 1, 'allow_resubmit' => true, 'allow_late' => true, 'published_at' => now()]);
        foreach ($students->take(18) as $i => $s) {
            $this->at($a->due_at->copy()->subHours(30 - $i * 2 + ($i > 15 ? 0 : 1)));
            $service->submit($a, $s, 'Nomor 1: a = 2, b = -8, sumbu simetri x = -(-8)/(2·2) = 2. Titik puncak f(2) = '.(-3 - $i % 4).'.', [], (string) Str::uuid());
            $a->submissions()->where('student_id', $s->id)->update(['score' => 70 + ($i * 7) % 29, 'feedback' => $i % 3 ? null : 'Langkahnya runtut. Periksa lagi tanda negatif di nomor 4.', 'graded_by' => $x1->teacher->user_id, 'graded_at' => $a->due_at->copy()->addDay(), 'graded_version' => 1, 'grade_published_at' => $a->due_at->copy()->addDays(2)]);
        }

        // Tugas berjalan: sebagian sudah masuk, "siswa" belum
        $this->at($now->copy()->subDays(4)->setTime(9, 0));
        $b = $x1->assignments()->create(['title' => 'Proyek mini: lintasan bola basket', 'instructions' => "Rekam satu lemparan bola basket dari samping, lalu tentukan persamaan parabolanya dari tiga titik.\n\nKumpulkan foto grafik dan perhitungan singkat. Boleh PDF atau foto.", 'due_at' => $now->copy()->addDays(2)->setTime(21, 0), 'weight' => 2, 'allow_resubmit' => true, 'allow_late' => true, 'published_at' => now()]);
        $file($b, 'Contoh laporan proyek.pdf', ['Contoh laporan: Lintasan Bola', '', 'Titik yang diukur: (0, 2), (2, 3.5), (4, 3)', 'Persamaan: y = -0.5x^2 + 1.75x + 2 ...', 'Kesimpulan: titik tertinggi sekitar 3.5 meter']);
        foreach ($students->slice(1, 9)->values() as $i => $s) {
            $this->at($now->copy()->subHours(40 - $i * 4));
            $service->submit($b, $s, 'Titik yang kami ukur: (0, 2), (2, 3,'.($i + 1).') dan (4, 3). Persamaan parabola diperoleh dengan substitusi ketiga titik.', [], (string) Str::uuid());
        }
        $this->courses['BIN X-1']->assignments()->create(['title' => 'Laporan observasi lingkungan sekolah', 'instructions' => 'Tulis 300 kata tentang satu sudut sekolah. Gunakan struktur yang sudah dibahas.', 'due_at' => $now->copy()->addDays(5)->setTime(23, 59), 'weight' => 1, 'published_at' => now()]);
        $this->courses['FIS X-1']->assignments()->create(['title' => 'Mengukur dengan jangka sorong', 'instructions' => 'Lampirkan foto hasil ukur tiga benda berbeda.', 'due_at' => $now->copy()->addDay()->setTime(20, 0), 'weight' => 1, 'published_at' => now()]);
    }

    private function attendance(Carbon $now): void
    {
        $service = app(AttendanceService::class);
        foreach (['MTK X-1', 'MTK X-2', 'BIN X-1', 'FIS X-1'] as $key) {
            $course = $this->courses[$key]->load('subject', 'classroom', 'schedules', 'teacher.user');
            $roster = $course->roster();
            for ($d = 24; $d >= 1; $d--) {
                $day = $now->copy()->subDays($d);
                foreach ($course->schedules->where('weekday', $day->dayOfWeekIso) as $slot) {
                    [$h, $min] = explode(':', $slot->starts);
                    $start = $day->copy()->setTime((int) $h, (int) $min);
                    $this->at($start);
                    $session = $service->open($course, $course->teacher->user, null, now(), 15, 90);
                    foreach ($roster as $i => $s) {
                        $dice = mt_rand(1, 100);
                        if ($dice <= 91) {
                            $this->at($start->copy()->addMinutes($dice <= 86 ? mt_rand(1, 13) : mt_rand(16, 28)));
                            $service->checkIn($s, $service->token($session), null);
                        }
                    }
                    $this->at($start->copy()->addMinutes(80));
                    $service->close($session);
                    foreach ($roster->whereNotIn('id', $session->records()->pluck('student_id'))->values() as $i => $s) {
                        if (mt_rand(1, 10) <= 7) {
                            $status = mt_rand(0, 1) ? 'sakit' : 'izin';
                            $service->setManual($session, $s, $status, $status === 'sakit' ? 'Surat dokter diterima wali kelas' : 'Izin acara keluarga dari orang tua');
                        }
                    }
                    $service->markRestAbsent($session->fresh());
                }
            }
        }
        // Satu sesi terbuka supaya absensi bisa langsung dicoba
        $this->at($now->copy()->subMinutes(4));
        $course = $this->courses['MTK X-1'];
        $open = $service->open($course, $course->teacher->user, 'Menggambar grafik fungsi kuadrat', now(), 15, 120);
        foreach ($course->roster()->slice(1, 11) as $s) {
            $this->at($now->copy()->subSeconds(mt_rand(20, 200)));
            $service->checkIn($s, $service->token($open), null);
        }
    }

    private function exams(Carbon $now): void
    {
        $service = app(ExamService::class);
        $course = $this->courses['MTK X-1'];
        $teacher = $course->teacher;
        $graph = $this->parabola();

        $bank = [
            ['Grafik', 'Grafik fungsi f(x) = 2x² - 8x + 5 terbuka ke arah …', ['atas', 'bawah', 'kiri', 'kanan'], 0, 'a = 2 bernilai positif, jadi parabola terbuka ke atas.'],
            ['Sumbu simetri', 'Sumbu simetri dari f(x) = x² - 6x + 8 adalah …', ['x = -6', 'x = -3', 'x = 3', 'x = 6', 'x = 8'], 2, 'x = -b/2a = 6/2 = 3.'],
            ['Titik puncak', 'Titik puncak dari f(x) = (x - 2)² + 3 adalah …', ['(-2, 3)', '(2, 3)', '(2, -3)', '(3, 2)'], 1, 'Bentuk puncak f(x) = a(x - p)² + q memiliki puncak (p, q).'],
            ['Diskriminan', 'Banyaknya titik potong grafik f(x) = x² + 4x + 4 dengan sumbu X adalah …', ['0', '1', '2', 'tak hingga'], 1, 'D = 16 - 16 = 0, jadi grafik menyinggung sumbu X di satu titik.'],
            ['Akar', 'Akar-akar persamaan x² - 5x + 6 = 0 adalah …', ['1 dan 6', '-2 dan -3', '2 dan 3', '-1 dan 6'], 2, 'x² - 5x + 6 = (x - 2)(x - 3).'],
            ['Nilai fungsi', 'Jika f(x) = 3x² - 2x + 1, maka f(2) = …', ['5', '7', '9', '11', '13'], 2, 'f(2) = 12 - 4 + 1 = 9.'],
            ['Grafik', 'Perhatikan grafik di bawah. Persamaan yang sesuai adalah …', ['y = x² - 4x + 3', 'y = x² + 4x + 3', 'y = -x² + 4x - 3', 'y = x² - 2x - 3'], 0, 'Grafik memotong sumbu X di 1 dan 3, serta terbuka ke atas: y = (x - 1)(x - 3).'],
            ['Nilai minimum', 'Nilai minimum dari f(x) = x² - 4x + 7 adalah …', ['2', '3', '4', '7'], 1, 'Puncak di x = 2, f(2) = 4 - 8 + 7 = 3.'],
        ];
        $ids = [];
        foreach ($bank as [$topic, $body, $options, $key, $why]) {
            $q = Question::create(['teacher_id' => $teacher->id, 'subject_id' => $course->subject_id, 'type' => 'pilihan', 'topic' => $topic, 'body' => $body, 'explanation' => $why, 'points' => 1, 'image_path' => str_contains($body, 'grafik di bawah') ? $graph : null]);
            foreach ($options as $i => $o) {
                $q->options()->create(['position' => $i + 1, 'body' => $o, 'is_correct' => $i === $key]);
            }
            $ids[] = $q->id;
        }
        $essays = [
            ['Jelaskan dengan kata-katamu sendiri mengapa tanda a pada f(x) = ax² + bx + c menentukan arah buka parabola.', 'Untuk nilai x yang besar, suku ax² mendominasi. Jika a positif, nilainya membesar ke atas; jika negatif, ke bawah.'],
            ['Sebuah bola dilempar dengan ketinggian h(t) = -5t² + 20t + 1 meter. Kapan bola mencapai titik tertinggi dan berapa tingginya? Tulis langkahnya.', 't = -20/(2·-5) = 2 detik, h(2) = -20 + 40 + 1 = 21 meter.'],
        ];
        foreach ($essays as [$body, $why]) {
            $ids[] = Question::create(['teacher_id' => $teacher->id, 'subject_id' => $course->subject_id, 'type' => 'esai', 'topic' => 'Penerapan', 'body' => $body, 'explanation' => $why, 'points' => 4])->id;
        }

        $make = function (string $title, Carbon $starts, Carbon $ends, int $minutes, array $questions, bool $review, array $courses, Carbon $publishedAt) use ($service, $teacher, $course) {
            $this->at($publishedAt);
            $exam = Exam::create(['teacher_id' => $teacher->id, 'subject_id' => $course->subject_id, 'title' => $title, 'starts_at' => $starts, 'ends_at' => $ends, 'duration_minutes' => $minutes, 'max_attempts' => 1, 'shuffle_questions' => true, 'shuffle_options' => true, 'show_review' => $review, 'instructions' => 'Kerjakan sendiri. Siapkan kertas buram untuk hitungan.']);
            $exam->courses()->attach($courses);
            $service->addQuestions($exam, $questions);
            $service->publish($exam->fresh());

            return $exam->fresh();
        };
        $sit = function (Exam $exam, $students, Carbon $begin, float $skill) use ($service) {
            foreach ($students as $s) {
                $this->at($begin->copy()->addSeconds(mt_rand(5, 240)));
                $attempt = $service->start($exam, $s);
                $answers = [];
                foreach ($exam->questions()->with('options')->get() as $q) {
                    $answers[] = $q->type === 'esai'
                        ? ['q' => $q->id, 'text' => ! str_contains($q->body, 'bola') ? 'Karena suku ax² paling berpengaruh saat x besar. Jika a positif hasilnya makin besar sehingga grafik naik di kedua ujung.' : 't = -b/2a = 2 detik, lalu h(2) = 21 meter.', 'rev' => 1]
                        : ['q' => $q->id, 'option' => mt_rand(1, 100) <= $skill * 100 ? $q->options->firstWhere('is_correct', true)->id : $q->options->random()->id, 'rev' => 1];
                }
                Carbon::setTestNow(now()->addMinutes(mt_rand(12, 24)));
                $service->submit($attempt, $answers);
            }
        };

        $roster = $course->roster();

        // 1) Selesai dan hasil terbit, dengan pembahasan
        $start = $now->copy()->subDays(12)->setTime(7, 30);
        $done = $make('Kuis 1: Grafik fungsi kuadrat', $start, $start->copy()->addHour(), 30, array_slice($ids, 0, 5), true, [$course->id], $start->copy()->subDays(3));
        $sit($done, $roster->take(19), $start, 0.72);
        $this->at($start->copy()->addHours(3));
        $service->publishResults($done->fresh());

        // 2) Selesai, esai menunggu diperiksa
        $start = $now->copy()->subDays(2)->setTime(8, 45);
        $essay = $make('Ulangan harian: Penerapan fungsi kuadrat', $start, $start->copy()->addMinutes(90), 60, [$ids[5], $ids[7], $ids[8], $ids[9]], false, [$course->id], $start->copy()->subDays(4));
        $sit($essay, $roster->take(17), $start, 0.65);

        // 3) Dibuka sekarang, siap dikerjakan akun "siswa"
        $make('Latihan ujian: Fungsi kuadrat', $now->copy()->subMinutes(30), $now->copy()->addDays(7), 45, $ids, true, [$course->id, $this->courses['MTK X-2']->id], $now->copy()->subDay());

        // 4) Terjadwal
        $period = ExamPeriod::first();
        $pas = $make('Penilaian Akhir Semester: Matematika', $now->copy()->addDays(8)->setTime(7, 30), $now->copy()->addDays(8)->setTime(9, 30), 90, $ids, false, [$course->id, $this->courses['MTK X-2']->id], $now->copy()->subHours(3));
        $pas->update(['exam_period_id' => $period->id]);
    }

    /** Grafik y = x² - 4x + 3 sebagai gambar soal. */
    private function parabola(): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }
        $w = 480; $h = 400; $u = 60; $ox = 120; $oy = 260;
        $img = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($img, 255, 255, 255); $grid = imagecolorallocate($img, 220, 224, 229); $ink = imagecolorallocate($img, 28, 36, 48); $curve = imagecolorallocate($img, 165, 29, 96);
        imagefill($img, 0, 0, $white);
        imageantialias($img, true);
        for ($x = $ox % $u; $x < $w; $x += $u) { imageline($img, $x, 0, $x, $h, $grid); }
        for ($y = $oy % $u; $y < $h; $y += $u) { imageline($img, 0, $y, $w, $y, $grid); }
        imagesetthickness($img, 2);
        imageline($img, 0, $oy, $w, $oy, $ink); imageline($img, $ox, 0, $ox, $h, $ink);
        for ($k = -1; $k <= 5; $k++) { if ($k) { imagestring($img, 5, $ox + $k * $u - 14, $oy + 8, (string) $k, $ink); } }
        for ($k = -2; $k <= 4; $k++) { if ($k) { imagestring($img, 5, $ox - 22, $oy - $k * $u + 3, (string) $k, $ink); } }
        imagestring($img, 5, $w - 16, $oy - 22, 'x', $ink); imagestring($img, 5, $ox + 10, 4, 'y', $ink);
        imagesetthickness($img, 3);
        $prev = null;
        for ($x = -1.0; $x <= 5.0; $x += 0.02) {
            $p = [(int) round($ox + $x * $u), (int) round($oy - ($x * $x - 4 * $x + 3) * $u)];
            if ($prev && min($p[1], $prev[1]) > -200) { imageline($img, $prev[0], $prev[1], $p[0], $p[1], $curve); }
            $prev = $p;
        }
        ob_start(); imagepng($img); $path = 'soal/demo-parabola.png';
        Storage::disk('local')->put($path, ob_get_clean());

        return $path;
    }

    /** PDF satu halaman yang sangat sederhana untuk lampiran contoh. */
    private function pdf(array $lines): string
    {
        $text = "BT /F1 13 Tf 60 780 Td 20 TL\n";
        foreach ($lines as $l) {
            $text .= '('.strtr($l, ['\\' => '\\\\', '(' => '\(', ')' => '\)']).") Tj T*\n";
        }
        $text .= 'ET';
        $objects = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>', '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>', '<< /Length '.strlen($text)." >>\nstream\n{$text}\nendstream", '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $o) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$o}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n".implode('', array_map(fn ($o) => sprintf("%010d 00000 n \n", $o), $offsets));

        return $pdf."trailer << /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}
