<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Services\AttendanceService;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index()
    {
        $student = $this->student();
        $courses = $student->courses()->with('subject')->get();
        $records = AttendanceRecord::with('session.course.subject')->where('student_id', $student->id)->get()->sortByDesc('session.starts_at');

        return view('student.attendance', [
            'token' => null,
            'openSessions' => AttendanceSession::open()->with('course.subject')->whereIn('course_id', $courses->pluck('id'))
                ->with(['records' => fn ($q) => $q->where('student_id', $student->id)])->orderBy('ends_at')->get(),
            'bySubject' => $records->groupBy(fn ($r) => $r->session->course->subject->name)->sortKeys(),
            'totals' => $records->countBy('status'),
            'recent' => $records->take(20),
        ]);
    }

    /** Tujuan QR bila dipindai dengan kamera bawaan ponsel. Membuka halaman tidak mengubah data; pencatatan lewat POST. */
    public function fromQr(string $token)
    {
        return view('student.attendance-qr', ['token' => $token]);
    }

    public function store(Request $request, AttendanceService $service)
    {
        $data = $request->validate(['token' => ['nullable', 'string', 'max:80', 'required_without:code'], 'code' => ['nullable', 'string', 'max:20', 'required_without:token']]);
        $result = $service->checkIn($this->student(), $data['token'] ?? null, $data['code'] ?? null);

        $record = $result['record'];
        $subject = $result['session']->course->subject->name;
        $status = AttendanceRecord::STATUSES[$record->status];
        $message = $result['duplicate']
            ? "Kehadiranmu di {$subject} sudah tercatat sebelumnya: {$status}."
            : "Kehadiranmu di {$subject} tercatat {$status} pukul ".$record->checked_in_at->format('H.i').'.';

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'status' => $record->status, 'label' => $status, 'duplicate' => $result['duplicate'], 'subject' => $subject, 'message' => $message])
            : redirect()->route('student.attendance')->with('ok', $message);
    }
}
