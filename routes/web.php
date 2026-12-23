<?php

use App\Http\Controllers\Admin\AcademicController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SharedController;
use App\Http\Controllers\Student;
use App\Http\Controllers\Teacher;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('masuk', [AuthController::class, 'login']);
    Route::get('lupa-sandi', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('lupa-sandi', [AuthController::class, 'sendReset'])->middleware('throttle:lupa-sandi')->name('password.email');
    Route::get('atur-sandi/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('atur-sandi', [AuthController::class, 'reset'])->middleware('throttle:lupa-sandi')->name('password.store');
});

Route::middleware(['auth', 'auth.session', 'ready'])->group(function () {
    Route::get('/', [AuthController::class, 'home']);
    Route::post('keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('ganti-sandi', [AuthController::class, 'showChange'])->name('password.change');
    Route::post('ganti-sandi', [AuthController::class, 'change'])->name('password.change.save');
    Route::get('profil', [SharedController::class, 'profile'])->name('profile');
    Route::put('profil', [SharedController::class, 'updateProfile'])->name('profile.save');
    Route::get('notifikasi', [SharedController::class, 'notifications'])->name('notifications');
    Route::post('notifikasi/baca', [SharedController::class, 'readAll'])->name('notifications.read');
    Route::get('notifikasi/{id}', [SharedController::class, 'openNotification'])->whereNumber('id')->name('notifications.open');
    Route::get('lampiran/{attachment}', [SharedController::class, 'download'])->name('attachments.show');

    Route::middleware('role:student')->group(function () {
        Route::get('a/{token}', [Student\AttendanceController::class, 'fromQr'])->name('attendance.qr');

        Route::prefix('siswa')->name('student.')->group(function () {
            Route::get('/', [Student\HomeController::class, 'index'])->name('home');
            Route::get('jadwal', [Student\HomeController::class, 'schedule'])->name('schedule');
            Route::get('absensi', [Student\AttendanceController::class, 'index'])->name('attendance');
            Route::post('absensi', [Student\AttendanceController::class, 'store'])->middleware('throttle:absen')->name('attendance.store');
            Route::get('kelas', [Student\CourseController::class, 'index'])->name('courses.index');
            Route::get('kelas/{course}', [Student\CourseController::class, 'show'])->name('courses.show');
            Route::get('materi/{material}', [Student\CourseController::class, 'material'])->name('materials.show');
            Route::get('tugas', [Student\CourseController::class, 'assignments'])->name('assignments.index');
            Route::get('tugas/{assignment}', [Student\CourseController::class, 'assignment'])->name('assignments.show');
            Route::post('tugas/{assignment}', [Student\CourseController::class, 'submit'])->middleware('throttle:unggah')->name('assignments.submit');
            Route::get('nilai', [Student\CourseController::class, 'grades'])->name('grades');
            Route::get('ujian', [Student\ExamController::class, 'index'])->name('exams.index');
            Route::get('ujian/{exam}', [Student\ExamController::class, 'show'])->name('exams.show');
            Route::post('ujian/{exam}/mulai', [Student\ExamController::class, 'start'])->name('exams.start');
            Route::get('percobaan/{attempt}', [Student\ExamController::class, 'attempt'])->name('attempts.show');
            Route::post('percobaan/{attempt}/simpan', [Student\ExamController::class, 'save'])->middleware('throttle:api-ujian')->name('attempts.save');
            Route::post('percobaan/{attempt}/kirim', [Student\ExamController::class, 'submit'])->name('attempts.submit');
            Route::get('percobaan/{attempt}/gambar/{question}', [Student\ExamController::class, 'image'])->name('attempts.image');
            Route::get('percobaan/{attempt}/hasil', [Student\ExamController::class, 'result'])->name('attempts.result');
        });
    });

    Route::middleware('role:teacher')->prefix('guru')->name('teacher.')->group(function () {
        Route::get('/', [Teacher\CourseController::class, 'home'])->name('home');
        Route::get('kelas', [Teacher\CourseController::class, 'index'])->name('courses.index');
        Route::get('kelas/{course}', [Teacher\CourseController::class, 'show'])->name('courses.show');

        Route::get('absensi', [Teacher\AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('absensi', [Teacher\AttendanceController::class, 'store'])->name('attendance.store');
        Route::get('absensi/{session}', [Teacher\AttendanceController::class, 'show'])->name('attendance.show');
        Route::get('absensi/{session}/status', [Teacher\AttendanceController::class, 'status'])->name('attendance.status');
        Route::get('absensi/{session}/csv', [Teacher\AttendanceController::class, 'csv'])->name('attendance.csv');
        Route::post('absensi/{session}/akhiri', [Teacher\AttendanceController::class, 'close'])->name('attendance.close');
        Route::post('absensi/{session}/kode', [Teacher\AttendanceController::class, 'newCode'])->name('attendance.code');
        Route::post('absensi/{session}/alpa', [Teacher\AttendanceController::class, 'markRest'])->name('attendance.rest');
        Route::put('absensi/{session}/siswa/{student}', [Teacher\AttendanceController::class, 'record'])->name('attendance.record');

        Route::get('kelas/{course}/materi/baru', [Teacher\ContentController::class, 'createMaterial'])->name('materials.create');
        Route::post('kelas/{course}/materi', [Teacher\ContentController::class, 'storeMaterial'])->name('materials.store');
        Route::get('materi/{material}', [Teacher\ContentController::class, 'editMaterial'])->name('materials.edit');
        Route::put('materi/{material}', [Teacher\ContentController::class, 'updateMaterial'])->name('materials.update');
        Route::delete('materi/{material}', [Teacher\ContentController::class, 'destroyMaterial'])->name('materials.destroy');
        Route::post('kelas/{course}/pengumuman', [Teacher\ContentController::class, 'storeAnnouncement'])->name('announcements.store');
        Route::delete('pengumuman/{announcement}', [Teacher\ContentController::class, 'destroyAnnouncement'])->name('announcements.destroy');

        Route::get('kelas/{course}/tugas/baru', [Teacher\AssignmentController::class, 'create'])->name('assignments.create');
        Route::post('kelas/{course}/tugas', [Teacher\AssignmentController::class, 'store'])->name('assignments.store');
        Route::get('tugas/{assignment}', [Teacher\AssignmentController::class, 'show'])->name('assignments.show');
        Route::get('tugas/{assignment}/ubah', [Teacher\AssignmentController::class, 'edit'])->name('assignments.edit');
        Route::put('tugas/{assignment}', [Teacher\AssignmentController::class, 'update'])->name('assignments.update');
        Route::delete('tugas/{assignment}', [Teacher\AssignmentController::class, 'destroy'])->name('assignments.destroy');
        Route::post('tugas/{assignment}/terbitkan', [Teacher\AssignmentController::class, 'publishGrades'])->name('assignments.publish');
        Route::get('pengumpulan/{submission}', [Teacher\AssignmentController::class, 'submission'])->name('submissions.show');
        Route::put('pengumpulan/{submission}', [Teacher\AssignmentController::class, 'grade'])->name('submissions.grade');

        Route::get('bank-soal', [Teacher\QuestionController::class, 'index'])->name('questions.index');
        Route::get('bank-soal/baru', [Teacher\QuestionController::class, 'create'])->name('questions.create');
        Route::post('bank-soal', [Teacher\QuestionController::class, 'store'])->name('questions.store');
        Route::get('bank-soal/{question}', [Teacher\QuestionController::class, 'edit'])->name('questions.edit');
        Route::put('bank-soal/{question}', [Teacher\QuestionController::class, 'update'])->name('questions.update');
        Route::delete('bank-soal/{question}', [Teacher\QuestionController::class, 'destroy'])->name('questions.destroy');
        Route::get('bank-soal/{question}/gambar', [Teacher\QuestionController::class, 'image'])->name('questions.image');

        Route::get('ujian', [Teacher\ExamController::class, 'index'])->name('exams.index');
        Route::get('ujian/baru', [Teacher\ExamController::class, 'create'])->name('exams.create');
        Route::post('ujian', [Teacher\ExamController::class, 'store'])->name('exams.store');
        Route::get('ujian/{exam}', [Teacher\ExamController::class, 'show'])->name('exams.show');
        Route::get('ujian/{exam}/ubah', [Teacher\ExamController::class, 'edit'])->name('exams.edit');
        Route::put('ujian/{exam}', [Teacher\ExamController::class, 'update'])->name('exams.update');
        Route::delete('ujian/{exam}', [Teacher\ExamController::class, 'destroy'])->name('exams.destroy');
        Route::get('ujian/{exam}/pantau', [Teacher\ExamController::class, 'monitor'])->name('exams.monitor');
        Route::get('ujian/{exam}/csv', [Teacher\ExamController::class, 'csv'])->name('exams.csv');
        Route::post('ujian/{exam}/soal', [Teacher\ExamController::class, 'addQuestions'])->name('exams.questions.add');
        Route::put('ujian/{exam}/soal/{question}', [Teacher\ExamController::class, 'updateQuestion'])->name('exams.questions.update');
        Route::get('ujian/{exam}/soal/{question}/gambar', [Teacher\ExamController::class, 'image'])->name('exams.image');
        Route::post('ujian/{exam}/jadwalkan', [Teacher\ExamController::class, 'publish'])->name('exams.publish');
        Route::post('ujian/{exam}/batalkan', [Teacher\ExamController::class, 'unpublish'])->name('exams.unpublish');
        Route::post('ujian/{exam}/hasil', [Teacher\ExamController::class, 'publishResults'])->name('exams.results');
        Route::delete('ujian/{exam}/hasil', [Teacher\ExamController::class, 'withdrawResults'])->name('exams.results.withdraw');
        Route::post('ujian/{exam}/susulan', [Teacher\ExamController::class, 'reschedule'])->name('exams.reschedule');
        Route::delete('susulan/{reschedule}', [Teacher\ExamController::class, 'cancelReschedule'])->name('reschedules.destroy');
        Route::post('ujian/{exam}/akses', [Teacher\ExamController::class, 'grant'])->name('exams.grant');
        Route::delete('akses/{grant}', [Teacher\ExamController::class, 'revoke'])->name('grants.destroy');
        Route::get('percobaan/{attempt}', [Teacher\ExamController::class, 'attempt'])->name('attempts.show');
        Route::put('percobaan/{attempt}', [Teacher\ExamController::class, 'grade'])->name('attempts.grade');

        Route::get('rekap', [Teacher\RecapController::class, 'index'])->name('recap');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [ReportController::class, 'home'])->name('home');

        Route::get('pengguna', [UserController::class, 'index'])->name('users.index');
        Route::get('pengguna/baru', [UserController::class, 'create'])->name('users.create');
        Route::post('pengguna', [UserController::class, 'store'])->name('users.store');
        Route::get('pengguna/impor', [UserController::class, 'showImport'])->name('users.import');
        Route::post('pengguna/impor', [UserController::class, 'import'])->name('users.import.store');
        Route::get('pengguna/impor/contoh', [UserController::class, 'template'])->name('users.template');
        Route::get('pengguna/{user}', [UserController::class, 'edit'])->name('users.edit');
        Route::put('pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('pengguna/{user}/reset', [UserController::class, 'resetPassword'])->name('users.reset');

        Route::get('kelas', [AcademicController::class, 'classes'])->name('classes.index');
        Route::post('kelas', [AcademicController::class, 'saveClass'])->name('classes.store');
        Route::get('kelas/{classroom}', [AcademicController::class, 'showClass'])->name('classes.show');
        Route::put('kelas/{classroom}', [AcademicController::class, 'saveClass'])->name('classes.update');
        Route::delete('kelas/{classroom}', [AcademicController::class, 'destroyClass'])->name('classes.destroy');
        Route::post('kelas/{classroom}/siswa', [AcademicController::class, 'enroll'])->name('classes.enroll');
        Route::delete('kelas/{classroom}/siswa/{student}', [AcademicController::class, 'unenroll'])->withoutScopedBindings()->name('classes.unenroll');
        Route::post('kelas/{classroom}/jadwal', [AcademicController::class, 'saveSchedule'])->name('schedules.store');
        Route::delete('jadwal/{schedule}', [AcademicController::class, 'destroySchedule'])->name('schedules.destroy');

        Route::get('mapel', [AcademicController::class, 'subjects'])->name('subjects.index');
        Route::post('mapel', [AcademicController::class, 'saveSubject'])->name('subjects.store');
        Route::put('mapel/{subject}', [AcademicController::class, 'saveSubject'])->name('subjects.update');
        Route::delete('mapel/{subject}', [AcademicController::class, 'destroySubject'])->name('subjects.destroy');

        Route::get('semester', [AcademicController::class, 'terms'])->name('terms.index');
        Route::post('semester', [AcademicController::class, 'saveTerm'])->name('terms.store');
        Route::put('semester/{term}', [AcademicController::class, 'saveTerm'])->name('terms.update');
        Route::post('semester/{term}/aktifkan', [AcademicController::class, 'activateTerm'])->name('terms.activate');
        Route::post('periode-ujian', [AcademicController::class, 'savePeriod'])->name('periods.store');
        Route::put('periode-ujian/{period}', [AcademicController::class, 'savePeriod'])->name('periods.update');
        Route::delete('periode-ujian/{period}', [AcademicController::class, 'destroyPeriod'])->name('periods.destroy');

        Route::get('penugasan', [AcademicController::class, 'assignments'])->name('courses.index');
        Route::post('penugasan', [AcademicController::class, 'saveCourse'])->name('courses.store');
        Route::delete('penugasan/{course}', [AcademicController::class, 'destroyCourse'])->name('courses.destroy');

        Route::get('laporan/kehadiran', [ReportController::class, 'attendance'])->name('reports.attendance');
        Route::get('laporan/pembelajaran', [ReportController::class, 'assignments'])->name('reports.assignments');
        Route::get('laporan/indikator', [ReportController::class, 'indicators'])->name('reports.indicators');
        Route::get('ujian', [ReportController::class, 'exams'])->name('exams.index');
        Route::get('ujian/{exam}/jawaban', [ReportController::class, 'examAnswers'])->name('exams.answers');
        Route::get('ujian/{exam}/gambar/{question}', [ReportController::class, 'examImage'])->name('exams.image');
        Route::get('percobaan/{attempt}', [ReportController::class, 'attemptAnswers'])->name('attempts.show');
        Route::get('log', [ReportController::class, 'audit'])->name('audit');
        Route::get('pengaturan', [ReportController::class, 'settings'])->name('settings');
        Route::put('pengaturan', [ReportController::class, 'saveSettings'])->name('settings.save');
    });
});
