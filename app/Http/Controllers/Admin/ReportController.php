<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Submission;
use App\Models\User;
use App\Services\ExamService;
use App\Support\Audit;
use App\Support\Csv;
use App\Support\Settings;
use App\Support\Uploads;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    public function home()
    {
        $term = AcademicTerm::current();
        $courses = $term ? Course::whereHas('classroom', fn ($q) => $q->where('academic_term_id', $term->id))->pluck('id') : collect();
        $today = AttendanceSession::whereIn('course_id', $courses)->whereDate('starts_at', today())->pluck('id');

        return view('admin.home', [
            'term' => $term,
            'counts' => User::where('is_active', true)->selectRaw('role, count(*) as n')->groupBy('role')->pluck('n', 'role'),
            'classCount' => $term?->classrooms()->count() ?? 0, 'courseCount' => $courses->count(),
            'todayMarks' => AttendanceRecord::whereIn('session_id', $today)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'todaySessions' => $today->count(),
            'openSessions' => AttendanceSession::open()->with('course.subject', 'course.classroom', 'course.teacher.user')->withCount('records')->get(),
            'exams' => Exam::with('subject', 'teacher.user', 'courses.classroom')->whereNotNull('published_at')->where('ends_at', '>', now())->orderBy('starts_at')->limit(6)->get(),
            'ungraded' => Submission::whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courses))->where('latest_version', '>', 0)->whereNull('graded_at')->count(),
            'withoutClass' => User::where('role', 'student')->where('is_active', true)->whereDoesntHave('student.classrooms', fn ($q) => $q->where('academic_term_id', $term?->id))->count(),
            'logs' => AuditLog::latest('id')->limit(6)->get(),
        ]);
    }

    private function filters(Request $request): array
    {
        $data = $request->validate(['kelas' => ['nullable', 'integer'], 'mapel' => ['nullable', 'integer'], 'dari' => ['nullable', 'date'], 'sampai' => ['nullable', 'date', 'after_or_equal:dari']]);
        $term = AcademicTerm::current();

        return [
            'term' => $term, 'kelas' => $data['kelas'] ?? null, 'mapel' => $data['mapel'] ?? null,
            'from' => isset($data['dari']) ? Carbon::parse($data['dari'])->startOfDay() : ($term?->starts_on->startOfDay() ?? now()->subMonths(6)),
            'to' => isset($data['sampai']) ? Carbon::parse($data['sampai'])->endOfDay() : ($term?->ends_on->endOfDay() ?? now()),
        ];
    }

    /** Rekap kehadiran sekolah per kelas dan mapel. */
    public function attendance(Request $request)
    {
        $f = $this->filters($request);
        $courses = Course::with('subject', 'classroom', 'teacher.user')
            ->whereHas('classroom', fn ($q) => $q->where('academic_term_id', $f['term']?->id))
            ->when($f['kelas'], fn ($q, $v) => $q->where('class_id', $v))->when($f['mapel'], fn ($q, $v) => $q->where('subject_id', $v))->get();

        $marks = DB::table('attendance_records as r')->join('attendance_sessions as s', 's.id', '=', 'r.session_id')
            ->whereIn('s.course_id', $courses->pluck('id'))->whereBetween('s.starts_at', [$f['from'], $f['to']])
            ->groupBy('s.course_id', 'r.status')->selectRaw('s.course_id, r.status, count(*) as n')->get()->groupBy('course_id');
        $sessions = AttendanceSession::whereIn('course_id', $courses->pluck('id'))->whereBetween('starts_at', [$f['from'], $f['to']])->selectRaw('course_id, count(*) as n')->groupBy('course_id')->pluck('n', 'course_id');

        $rows = $courses->map(function ($c) use ($marks, $sessions) {
            $count = array_merge(array_fill_keys(array_keys(AttendanceRecord::STATUSES), 0), $marks->get($c->id, collect())->pluck('n', 'status')->all());
            $total = array_sum($count);

            return ['course' => $c, 'sessions' => $sessions[$c->id] ?? 0, 'count' => $count, 'rate' => $total ? round(($count['hadir'] + $count['terlambat']) / $total * 100, 1) : null];
        })->sortBy(fn ($r) => $r['course']->classroom->name.$r['course']->subject->name, SORT_NATURAL)->values();

        if ($request->query('unduh') === 'csv') {
            return Csv::download('rekap-kehadiran.csv', ['Kelas', 'Mapel', 'Guru', 'Sesi', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa', 'Kehadiran (%)'],
                $rows->map(fn ($r) => [$r['course']->classroom->name, $r['course']->subject->name, $r['course']->teacher->user->name, $r['sessions'], ...array_values($r['count']), $r['rate']]));
        }

        return view('admin.report-attendance', ['f' => $f, 'rows' => $rows] + $this->options($f['term']));
    }

    private function options(?AcademicTerm $term): array
    {
        return [
            'classes' => Classroom::where('academic_term_id', $term?->id)->orderBy('grade_level')->orderBy('name')->get(),
            'subjects' => \App\Models\Subject::orderBy('name')->get(),
        ];
    }

    /** Pemantauan tugas: jumlah saja, tanpa isi jawaban. */
    public function assignments(Request $request)
    {
        $f = $this->filters($request);
        $rows = Course::with('subject', 'classroom', 'teacher.user')->whereHas('classroom', fn ($q) => $q->where('academic_term_id', $f['term']?->id))
            ->when($f['kelas'], fn ($q, $v) => $q->where('class_id', $v))->when($f['mapel'], fn ($q, $v) => $q->where('subject_id', $v))
            ->withCount(['materials' => fn ($q) => $q->published(), 'assignments' => fn ($q) => $q->published()])->get()
            ->map(function ($c) {
                $q = Submission::whereHas('assignment', fn ($a) => $a->where('course_id', $c->id))->where('latest_version', '>', 0);

                return ['course' => $c, 'students' => $c->classroom->students()->count(), 'submitted' => (clone $q)->count(), 'late' => (clone $q)->where('is_late', true)->count(), 'graded' => (clone $q)->whereNotNull('graded_at')->count()];
            })->sortBy(fn ($r) => $r['course']->classroom->name.$r['course']->subject->name, SORT_NATURAL)->values();

        return view('admin.report-assignments', ['f' => $f, 'rows' => $rows] + $this->options($f['term']));
    }

    public function exams()
    {
        app(ExamService::class)->finalizeExpired();

        return view('admin.exams', ['exams' => Exam::with('subject', 'teacher.user', 'courses.classroom', 'period')->whereNotNull('published_at')
            ->withCount(['attempts as running_count' => fn ($q) => $q->where('status', 'berjalan'), 'attempts as finished_count' => fn ($q) => $q->where('status', '!=', 'berjalan')->where('kind', 'utama'), 'attempts as ungraded_count' => fn ($q) => $q->where('status', '!=', 'berjalan')->where('is_graded', false)])
            ->with(['grants' => fn ($q) => $q->where('user_id', auth()->id())->where('expires_at', '>', now())])
            ->latest('starts_at')->paginate(20)]);
    }

    /** Hanya dengan wewenang khusus dari guru, dan setiap pembukaan tercatat. */
    public function examAnswers(Exam $exam)
    {
        $this->authorize('readAnswers', $exam);

        return view('admin.exam-answers', ['exam' => $exam->load('subject', 'teacher.user'), 'grant' => $exam->grants()->where('user_id', auth()->id())->where('expires_at', '>', now())->latest()->first(),
            'attempts' => $exam->attempts()->with('student.user')->where('status', '!=', 'berjalan')->get()->sortBy('student.user.name')]);
    }

    public function attemptAnswers(ExamAttempt $attempt)
    {
        $this->authorize('readAnswers', $attempt->exam);
        abort_if($attempt->isRunning(), 409, 'Siswa masih mengerjakan ujian ini.');
        $attempt->load('student.user', 'exam.subject', 'exam.questions.options');
        Audit::log('ujian.baca_jawaban', $attempt, "Membuka jawaban {$attempt->student->user->name} pada {$attempt->exam->title}");

        return view('teacher.attempt', ['attempt' => $attempt, 'exam' => $attempt->exam, 'answers' => $attempt->answers()->get()->keyBy('exam_question_id'), 'nextId' => null, 'remaining' => 0, 'readonly' => true]);
    }

    public function examImage(Exam $exam, \App\Models\ExamQuestion $question)
    {
        $this->authorize('readAnswers', $exam);
        abort_unless($question->exam_id === $exam->id && $question->image_path, 404);

        return Storage::disk('local')->response($question->image_path);
    }

    /** Indikator pilot PRD bab 11. */
    public function indicators(Request $request)
    {
        $days = in_array($request->integer('hari'), [7, 30, 90], true) ? $request->integer('hari') : 30;
        $since = now()->subDays($days);
        $events = DB::table('metric_events')->where('created_at', '>=', $since)->selectRaw('name, outcome, reason, count(*) as n')->groupBy('name', 'outcome', 'reason')->get();

        $rate = function (string $name) use ($events) {
            $e = $events->where('name', $name);
            $ok = $e->where('outcome', 'success')->sum('n');
            $error = $e->where('outcome', 'error')->sum('n');

            return ['ok' => $ok, 'error' => $error, 'rejected' => $e->where('outcome', 'rejected')->sum('n'), 'rate' => $ok + $error > 0 ? round($ok / ($ok + $error) * 100, 1) : null];
        };

        $sessions = AttendanceSession::where('starts_at', '>=', $since)->where(fn ($q) => $q->whereNotNull('closed_at')->orWhere('ends_at', '<=', now()));
        $total = (clone $sessions)->count();
        // Izin/sakit/alpa memang ditetapkan guru; yang dihitung koreksi hanya perubahan dan hadir yang dicatat manual.
        $corrected = (clone $sessions)->whereHas('records', fn ($q) => $q->where('is_corrected', true)->orWhere(fn ($w) => $w->where('method', 'manual')->whereIn('status', ['hadir', 'terlambat'])))->count();

        return view('admin.indicators', [
            'days' => $days, 'sessionTotal' => $total, 'sessionClean' => $total - $corrected, 'sessionRate' => $total ? round(($total - $corrected) / $total * 100, 1) : null,
            'checkin' => $rate('attendance.checkin'), 'submit' => $rate('assignment.submit'), 'exam' => $rate('exam.submit'),
            'network' => $events->where('name', 'exam.autosave')->where('outcome', 'network')->sum('n'),
            'autoDeadline' => $events->where('name', 'exam.submit')->where('reason', 'auto_deadline')->sum('n'),
            'reasons' => $events->where('outcome', 'rejected')->sortByDesc('n')->values(),
        ]);
    }

    public function audit(Request $request)
    {
        $f = $request->validate(['jenis' => ['nullable', 'string', 'max:40'], 'cari' => ['nullable', 'string', 'max:80']]);

        return view('admin.audit', [
            'logs' => AuditLog::when($f['jenis'] ?? null, fn ($q, $v) => $q->whereLike('action', $v.'.%'))
                ->when($f['cari'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->whereLike('summary', "%{$v}%")->orWhereLike('actor_name', "%{$v}%")))
                ->latest('id')->paginate(40)->withQueryString(),
            'groups' => AuditLog::distinct()->pluck('action')->map(fn ($a) => explode('.', $a)[0])->unique()->sort()->values(),
        ]);
    }

    public function settings()
    {
        return view('admin.settings', ['s' => Settings::all(), 'serverMb' => Uploads::serverLimitMb()]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'school_name' => ['required', 'string', 'max:120'],
            'attendance_late_minutes' => ['required', 'integer', 'between:0,240'],
            'attendance_duration_minutes' => ['required', 'integer', 'between:1,480', 'gte:attendance_late_minutes'],
            'attendance_qr_seconds' => ['required', 'integer', 'between:10,120'],
            'attendance_code_attempts' => ['required', 'integer', 'between:3,20'],
            'attendance_code_lock_minutes' => ['required', 'integer', 'between:1,60'],
            'upload_max_mb' => ['required', 'integer', 'between:1,100'],
            'upload_types' => ['required', 'string', 'max:200', 'regex:/^[a-zA-Z0-9, ]+$/'],
            'exam_autosave_seconds' => ['required', 'integer', 'between:5,60'],
        ]);
        $data['upload_types'] = implode(',', array_unique(array_filter(array_map('trim', explode(',', strtolower($data['upload_types']))))));
        $data['exam_review_allowed'] = (int) $request->boolean('exam_review_allowed');
        $data['exam_require_period'] = (int) $request->boolean('exam_require_period');

        $before = Settings::all();
        Settings::put($data);
        $changes = collect($data)->filter(fn ($v, $k) => (string) $before[$k] !== (string) $v)->map(fn ($v, $k) => [$before[$k], $v])->all();
        if ($changes) {
            Audit::log('pengaturan.ubah', null, 'Mengubah kebijakan sekolah', $changes);
        }

        return back()->with('ok', 'Pengaturan disimpan.');
    }
}
