<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\Classroom;
use App\Models\ClassSchedule;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\ExamPeriod;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\AccountService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Semester, periode ujian, kelas, mapel, penugasan guru, dan jadwal pelajaran. */
class AcademicController extends Controller
{
    // --- Semester dan periode ujian

    public function terms()
    {
        return view('admin.terms', ['terms' => AcademicTerm::withCount('classrooms')->latest('starts_on')->get(), 'periods' => ExamPeriod::with('term')->withCount('exams')->latest('starts_at')->get()]);
    }

    public function saveTerm(Request $request, ?AcademicTerm $term = null)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60', Rule::unique('academic_terms')->ignore($term?->id)], 'starts_on' => ['required', 'date'], 'ends_on' => ['required', 'date', 'after:starts_on']]);
        $term = $term?->exists ? tap($term)->update($data) : AcademicTerm::create($data + ['is_active' => ! AcademicTerm::exists()]);
        Audit::log('semester.simpan', $term, "Menyimpan semester {$term->name}");

        return back()->with('ok', 'Semester disimpan.');
    }

    public function activateTerm(AcademicTerm $term)
    {
        DB::transaction(function () use ($term) {
            AcademicTerm::where('is_active', true)->update(['is_active' => false]);
            $term->update(['is_active' => true]);
        });
        Audit::log('semester.aktifkan', $term, "Mengaktifkan semester {$term->name}");

        return back()->with('ok', "{$term->name} sekarang menjadi semester aktif.");
    }

    public function savePeriod(Request $request, ?ExamPeriod $period = null)
    {
        $data = $request->validate(['academic_term_id' => ['required', 'exists:academic_terms,id'], 'name' => ['required', 'string', 'max:80'], 'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after:starts_at']]);
        $period = $period?->exists ? tap($period)->update($data) : ExamPeriod::create($data);
        Audit::log('periode_ujian.simpan', $period, "Menyimpan periode ujian {$period->name}");

        return back()->with('ok', 'Periode ujian disimpan.');
    }

    public function destroyPeriod(ExamPeriod $period)
    {
        if ($period->exams()->exists()) {
            throw new RuleViolation('in_use', 'Periode ini masih dipakai ujian, jadi tidak bisa dihapus.');
        }
        $period->delete();

        return back()->with('ok', 'Periode ujian dihapus.');
    }

    // --- Mapel

    public function subjects()
    {
        return view('admin.subjects', ['subjects' => Subject::withCount('courses')->orderBy('name')->get()]);
    }

    public function saveSubject(Request $request, ?Subject $subject = null)
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = $request->validate(['code' => ['required', 'string', 'max:12', Rule::unique('subjects')->ignore($subject?->id)], 'name' => ['required', 'string', 'max:80']]);
        $subject = $subject?->exists ? tap($subject)->update($data) : Subject::create($data);
        Audit::log('mapel.simpan', $subject, "Menyimpan mapel {$subject->name}");

        return back()->with('ok', 'Mata pelajaran disimpan.');
    }

    public function destroySubject(Subject $subject)
    {
        if ($subject->courses()->exists() || DB::table('questions')->where('subject_id', $subject->id)->exists() || DB::table('exams')->where('subject_id', $subject->id)->exists()) {
            throw new RuleViolation('in_use', 'Mapel ini sudah dipakai, jadi tidak bisa dihapus.');
        }
        $subject->delete();

        return back()->with('ok', 'Mata pelajaran dihapus.');
    }

    // --- Kelas

    public function classes(Request $request)
    {
        $terms = AcademicTerm::latest('starts_on')->get();
        $term = $terms->firstWhere('id', $request->integer('semester')) ?? $terms->firstWhere('is_active', true) ?? $terms->first();

        return view('admin.classes', [
            'terms' => $terms, 'term' => $term, 'teachers' => $this->teachers(),
            'classes' => $term ? $term->classrooms()->with('homeroomTeacher.user')->withCount(['students', 'courses'])->orderBy('grade_level')->orderBy('name')->get() : collect(),
        ]);
    }

    private function teachers()
    {
        return Teacher::with('user')->whereHas('user', fn ($q) => $q->where('is_active', true))->get()->sortBy('user.name')->values();
    }

    public function saveClass(Request $request, ?Classroom $classroom = null)
    {
        $termId = $classroom?->academic_term_id ?? $request->input('academic_term_id');
        $data = $request->validate([
            'academic_term_id' => [$classroom?->exists ? 'exclude' : 'required', 'exists:academic_terms,id'],
            'name' => ['required', 'string', 'max:40', Rule::unique('classes')->where('academic_term_id', $termId)->ignore($classroom?->id)],
            'grade_level' => ['required', 'integer', 'in:10,11,12'],
            'homeroom_teacher_id' => ['nullable', 'exists:teachers,id'],
        ]);
        $classroom = $classroom?->exists ? tap($classroom)->update($data) : Classroom::create($data);
        Audit::log('kelas.simpan', $classroom, "Menyimpan kelas {$classroom->name}");

        return redirect()->route('admin.classes.show', $classroom)->with('ok', 'Kelas disimpan.');
    }

    public function showClass(Classroom $classroom)
    {
        $classroom->load('term', 'homeroomTeacher.user', 'courses.subject', 'courses.teacher.user', 'courses.schedules');
        $elsewhere = Enrollment::whereNull('left_at')->whereHas('classroom', fn ($q) => $q->where('academic_term_id', $classroom->academic_term_id))->select('student_id');

        return view('admin.class', [
            'classroom' => $classroom,
            'students' => $classroom->students()->with('user')->get()->sortBy('user.name')->values(),
            'available' => Student::with('user')->whereHas('user', fn ($q) => $q->where('is_active', true))->whereNotIn('id', $elsewhere)->get()->sortBy('user.name')->values(),
            'teachers' => $this->teachers(), 'subjects' => Subject::orderBy('name')->get(),
            'schedule' => $classroom->courses->flatMap(fn ($c) => $c->schedules->each->setRelation('course', $c))->sortBy('starts')->groupBy('weekday')->sortKeys(),
        ]);
    }

    public function destroyClass(Classroom $classroom)
    {
        if ($classroom->courses()->exists() || $classroom->enrollments()->exists()) {
            throw new RuleViolation('in_use', 'Kelas yang sudah punya siswa atau penugasan guru tidak bisa dihapus.');
        }
        $classroom->delete();

        return redirect()->route('admin.classes.index')->with('ok', 'Kelas dihapus.');
    }

    public function enroll(Request $request, Classroom $classroom, AccountService $accounts)
    {
        $data = $request->validate(['students' => ['required', 'array'], 'students.*' => ['integer', 'exists:students,id']], ['students.required' => 'Centang siswa yang ingin ditambahkan.']);
        foreach (Student::with('user')->findMany($data['students']) as $student) {
            $accounts->moveToClass($student, $classroom);
        }

        return back()->with('ok', count($data['students'])." siswa masuk {$classroom->name}.");
    }

    public function unenroll(Classroom $classroom, Student $student)
    {
        Enrollment::where('class_id', $classroom->id)->where('student_id', $student->id)->whereNull('left_at')->update(['left_at' => now()]);
        Audit::log('kelas.anggota', $classroom, "{$student->user->name} keluar dari {$classroom->name}");

        return back()->with('ok', "{$student->user->name} dikeluarkan dari {$classroom->name}. Riwayat nilainya tetap tersimpan.");
    }

    // --- Penugasan guru dan jadwal

    public function assignments()
    {
        return view('admin.assignments', [
            'teachers' => $this->teachers()->load(['courses' => fn ($q) => $q->whereHas('classroom.term', fn ($t) => $t->where('is_active', true)), 'courses.subject', 'courses.classroom', 'courses.schedules']),
            'classes' => Classroom::whereHas('term', fn ($q) => $q->where('is_active', true))->orderBy('grade_level')->orderBy('name')->get(),
            'subjects' => Subject::orderBy('name')->get(), 'term' => AcademicTerm::current(),
        ]);
    }

    public function saveCourse(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['required', 'exists:classes,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'teacher_id' => ['required', 'exists:teachers,id'],
        ]);
        $course = Course::firstOrNew(['class_id' => $data['class_id'], 'subject_id' => $data['subject_id']]);
        $before = $course->exists ? $course->teacher->user->name : null;
        $course->fill(['teacher_id' => $data['teacher_id']])->save();
        $course->load('subject', 'classroom', 'teacher.user');
        Audit::log('penugasan.simpan', $course, "{$course->teacher->user->name} mengampu {$course->label}".($before && $before !== $course->teacher->user->name ? " (menggantikan {$before})" : ''));

        return back()->with('ok', "{$course->teacher->user->name} mengampu {$course->label}.");
    }

    public function destroyCourse(Course $course)
    {
        if ($course->sessions()->exists() || $course->materials()->exists() || $course->assignments()->exists() || $course->announcements()->exists() || $course->exams()->exists()) {
            throw new RuleViolation('in_use', 'Penugasan ini sudah punya absensi, materi, tugas, atau ujian. Ganti gurunya saja agar riwayat tetap utuh.');
        }
        $label = $course->load('subject', 'classroom')->label;
        $course->delete();
        Audit::log('penugasan.hapus', null, "Menghapus penugasan {$label}");

        return back()->with('ok', 'Penugasan dihapus.');
    }

    public function saveSchedule(Request $request, Classroom $classroom)
    {
        $data = $request->validate([
            'course_id' => ['required', Rule::exists('teaching_assignments', 'id')->where('class_id', $classroom->id)],
            'weekday' => ['required', 'integer', 'between:1,7'],
            'starts' => ['required', 'date_format:H:i'], 'ends' => ['required', 'date_format:H:i', 'after:starts'],
            'room' => ['nullable', 'string', 'max:40'],
        ]);
        $course = Course::with('teacher.user')->find($data['course_id']);
        $overlap = ClassSchedule::with('course.subject', 'course.classroom')->where('weekday', $data['weekday'])->where('starts', '<', $data['ends'])->where('ends', '>', $data['starts'])
            ->whereHas('course', fn ($q) => $q->where(fn ($w) => $w->where('class_id', $classroom->id)->orWhere('teacher_id', $course->teacher_id))
                ->whereHas('classroom', fn ($c) => $c->where('academic_term_id', $classroom->academic_term_id)))->first();
        if ($overlap) {
            throw new RuleViolation('schedule_clash', "Bentrok dengan {$overlap->course->label} pukul {$overlap->starts}–{$overlap->ends}".($overlap->course->class_id !== $classroom->id ? " yang diajar guru yang sama." : '.'));
        }
        ClassSchedule::create($data);

        return redirect()->to(route('admin.classes.show', $classroom).'#jadwal')->with('ok', 'Jam pelajaran ditambahkan.');
    }

    public function destroySchedule(ClassSchedule $schedule)
    {
        $schedule->delete();

        return back()->with('ok', 'Jam pelajaran dihapus.');
    }
}
