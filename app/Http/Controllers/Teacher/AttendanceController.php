<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Student;
use App\Services\AttendanceService;
use App\Support\Csv;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $attendance) {}

    public function index()
    {
        $teacher = $this->teacher();

        return view('teacher.attendance', [
            'courses' => CourseController::activeCourses($teacher),
            'sessions' => AttendanceSession::with('course.subject', 'course.classroom', 'records')
                ->whereIn('course_id', $teacher->courses()->select('id'))->latest('starts_at')->paginate(20),
            'defaults' => ['late' => Settings::int('attendance_late_minutes'), 'duration' => Settings::int('attendance_duration_minutes')],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer'],
            'title' => ['nullable', 'string', 'max:150'],
            'starts_at' => ['nullable', 'date', 'after:-5 minutes', 'before:+60 days'],
            'late_minutes' => ['required', 'integer', 'min:0', 'max:240', 'lte:duration_minutes'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:480'],
        ]);
        $course = Course::with('subject', 'classroom')->findOrFail($data['course_id']);
        $this->authorize('manage', $course);

        $starts = ! empty($data['starts_at']) ? Carbon::parse($data['starts_at'])->max(now()) : now();
        $session = $this->attendance->open($course, $request->user(), $data['title'] ?? null, $starts, (int) $data['late_minutes'], (int) $data['duration_minutes']);

        return redirect()->route('teacher.attendance.show', $session)->with('ok', 'Sesi absensi dibuat.');
    }

    public function show(AttendanceSession $session)
    {
        $this->authorize('manage', $session);
        $session->load('course.subject', 'course.classroom', 'records');

        return view('teacher.attendance-session', [
            'session' => $session,
            'roster' => $this->rosterWithPast($session),
            'records' => $session->records->keyBy('student_id'),
            'history' => AuditLog::where('subject_type', 'AttendanceRecord')->whereIn('subject_id', $session->records->pluck('id'))->latest('id')->get()->groupBy('subject_id'),
        ]);
    }

    /** Siswa yang sudah pindah kelas tetap tampil bila punya catatan di sesi ini. */
    private function rosterWithPast(AttendanceSession $session)
    {
        $roster = $session->course->roster();
        $extra = $session->records->pluck('student_id')->diff($roster->pluck('id'));

        return $extra->isEmpty() ? $roster : $roster->concat(Student::with('user')->findMany($extra))->sortBy('user.name')->values();
    }

    /** Dipanggil layar guru tiap beberapa detik: token QR terbaru dan daftar hadir. */
    public function status(AttendanceSession $session)
    {
        $this->authorize('manage', $session);
        $open = $session->isOpen();

        return response()->json([
            'state' => $session->state(),
            'url' => $open ? route('attendance.qr', $this->attendance->token($session)) : null,
            'code' => $open ? $session->code : null,
            'next' => $this->attendance->secondsLeft(),
            'now' => now()->getTimestampMs(),
            'records' => $session->records()->get()->map(fn ($r) => [
                'student' => $r->student_id, 'status' => $r->status, 'label' => AttendanceRecord::STATUSES[$r->status],
                'letter' => AttendanceRecord::LETTERS[$r->status], 'time' => $r->checked_in_at?->format('H.i'), 'method' => $r->method,
            ]),
        ]);
    }

    public function close(AttendanceSession $session)
    {
        $this->authorize('manage', $session);
        $this->attendance->close($session);

        return redirect()->route('teacher.attendance.show', $session)->with('ok', 'Sesi diakhiri. Periksa siswa yang belum tercatat di bawah.');
    }

    public function newCode(AttendanceSession $session)
    {
        $this->authorize('manage', $session);
        abort_unless($session->isOpen(), 409, 'Sesi sudah selesai.');
        $session->update(['code' => $this->attendance->newCode(), 'secret' => Str::random(48)]);

        return back()->with('ok', 'Kode dan QR baru dibuat. Kode lama tidak berlaku lagi.');
    }

    public function record(Request $request, AttendanceSession $session, Student $student)
    {
        $this->authorize('manage', $session);
        abort_unless($session->course->hasStudent($student) || $session->records()->where('student_id', $student->id)->exists(), 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(AttendanceRecord::STATUSES))],
            'reason' => ['required', 'string', 'min:3', 'max:300'],
        ]);
        $this->attendance->setManual($session, $student->load('user'), $data['status'], $data['reason']);

        return back()->with('ok', "Kehadiran {$student->user->name} disimpan sebagai ".AttendanceRecord::STATUSES[$data['status']].'.');
    }

    public function markRest(AttendanceSession $session)
    {
        $this->authorize('manage', $session);
        $count = $this->attendance->markRestAbsent($session);

        return back()->with('ok', $count > 0 ? "{$count} siswa ditandai alpa." : 'Semua siswa sudah punya status.');
    }

    public function csv(AttendanceSession $session)
    {
        $this->authorize('manage', $session);
        $session->load('course.subject', 'course.classroom', 'records');
        $records = $session->records->keyBy('student_id');

        return Csv::download(Str::slug('absensi '.$session->course->label.' '.$session->starts_at->format('Y-m-d Hi')).'.csv',
            ['NIS', 'Nama', 'Status', 'Waktu', 'Cara', 'Keterangan'],
            $this->rosterWithPast($session)->map(fn ($s) => [
                $s->nis, $s->user->name, AttendanceRecord::STATUSES[$records[$s->id]->status ?? ''] ?? 'Belum tercatat',
                ($records[$s->id] ?? null)?->checked_in_at?->format('Y-m-d H:i:s'), ($records[$s->id] ?? null)?->method, ($records[$s->id] ?? null)?->note,
            ]));
    }
}
