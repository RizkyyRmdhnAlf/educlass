<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\AttendanceSession;
use App\Models\ClassSchedule;
use App\Models\Exam;
use App\Models\Material;

class HomeController extends Controller
{
    public function index()
    {
        $student = $this->student();
        $courseIds = $student->courses()->pluck('id');

        return view('student.home', [
            'student' => $student,
            'classroom' => $student->currentClassroom(),
            'today' => $this->schedules($courseIds)->where('weekday', now()->dayOfWeekIso)->values(),
            'openSessions' => AttendanceSession::open()->with('course.subject', 'course.classroom')->whereIn('course_id', $courseIds)
                ->with(['records' => fn ($q) => $q->where('student_id', $student->id)])->get(),
            'assignments' => $this->pendingAssignments($student, $courseIds)->take(5),
            'exams' => Exam::forStudent($student)->with('subject')->where('ends_at', '>', now())->orderBy('starts_at')->limit(4)->get()
                ->reject(fn ($e) => $student->attempts()->where('exam_id', $e->id)->where('status', '!=', 'berjalan')->count() >= $e->max_attempts),
            'materials' => Material::published()->with('course.subject')->whereIn('course_id', $courseIds)->latest('published_at')->limit(4)->get(),
            'announcements' => Announcement::published()->with('course.subject')->whereIn('course_id', $courseIds)->latest('published_at')->limit(3)->get(),
        ]);
    }

    public function schedule()
    {
        $student = $this->student();
        $courseIds = $student->courses()->whereHas('classroom.term', fn ($q) => $q->where('is_active', true))->pluck('id');

        $agenda = Assignment::published()->with('course.subject')->whereIn('course_id', $courseIds)->where('due_at', '>=', now()->startOfDay())->get()
            ->map(fn ($a) => ['at' => $a->due_at, 'kind' => 'Tenggat tugas', 'icon' => 'clipboard', 'title' => $a->title, 'sub' => $a->course->subject->name, 'url' => route('student.assignments.show', $a)])
            ->concat(Exam::forStudent($student)->with('subject')->where('ends_at', '>', now())->get()
                ->map(fn ($e) => ['at' => $e->starts_at, 'kind' => 'Ujian', 'icon' => 'pencil', 'title' => $e->title, 'sub' => $e->subject->name.', '.$e->duration_minutes.' menit', 'url' => route('student.exams.show', $e)]))
            ->concat($student->hasMany(\App\Models\ExamReschedule::class)->with('exam.subject')->whereNull('used_at')->where('ends_at', '>', now())->get()
                ->map(fn ($r) => ['at' => $r->starts_at, 'kind' => ucfirst($r->kind).' ujian', 'icon' => 'pencil', 'title' => $r->exam->title, 'sub' => $r->exam->subject->name, 'url' => route('student.exams.show', $r->exam)]))
            ->sortBy('at')->groupBy(fn ($i) => $i['at']->toDateString());

        return view('student.schedule', ['days' => $this->schedules($courseIds)->groupBy('weekday'), 'agenda' => $agenda]);
    }

    private function schedules($courseIds)
    {
        return ClassSchedule::with('course.subject', 'course.teacher.user')->whereIn('course_id', $courseIds)
            ->whereHas('course.classroom.term', fn ($q) => $q->where('is_active', true))->orderBy('weekday')->orderBy('starts')->get();
    }

    public static function pendingAssignments($student, $courseIds)
    {
        return Assignment::published()->with('course.subject')->whereIn('course_id', $courseIds)
            ->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $student->id)->where('latest_version', '>', 0))
            ->where(fn ($q) => $q->whereNull('due_at')->orWhere('allow_late', true)->orWhere('due_at', '>', now()))
            ->whereHas('course.classroom.term', fn ($q) => $q->where('is_active', true))
            ->orderByRaw('due_at is null')->orderBy('due_at')->get();
    }
}
