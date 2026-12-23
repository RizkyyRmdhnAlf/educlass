<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassSchedule;
use App\Models\Course;
use App\Models\ExamAttempt;
use App\Models\Submission;
use App\Support\Settings;

class CourseController extends Controller
{
    public function home()
    {
        $teacher = $this->teacher();
        $courses = $this->activeCourses($teacher);
        $ids = $courses->pluck('id');

        return view('teacher.home', [
            'teacher' => $teacher,
            'courses' => $courses,
            'today' => ClassSchedule::with('course.subject', 'course.classroom')->whereIn('course_id', $ids)->where('weekday', now()->dayOfWeekIso)->orderBy('starts')->get(),
            'openSessions' => AttendanceSession::open()->with('course.subject', 'course.classroom')->withCount('records')->whereIn('course_id', $ids)->get(),
            'todaySessions' => AttendanceSession::whereIn('course_id', $ids)->whereDate('starts_at', today())->pluck('id', 'course_id'),
            'ungraded' => Submission::with('assignment.course.subject', 'assignment.course.classroom')->whereHas('assignment', fn ($q) => $q->whereIn('course_id', $ids))
                ->where('latest_version', '>', 0)->where(fn ($q) => $q->whereNull('graded_at')->orWhereColumn('graded_version', '<', 'latest_version'))
                ->get()->groupBy('assignment_id'),
            'essays' => ExamAttempt::with('exam.subject')->whereHas('exam', fn ($q) => $q->where('teacher_id', $teacher->id))
                ->where('status', '!=', 'berjalan')->where('is_graded', false)->get()->groupBy('exam_id'),
            'exams' => $teacher->exams()->with('subject', 'courses.classroom')->whereNotNull('published_at')->where('ends_at', '>', now())->orderBy('starts_at')->limit(5)->get(),
        ]);
    }

    public function index()
    {
        $courses = $this->teacher()->courses()->with('subject', 'classroom.term')
            ->withCount(['materials', 'assignments', 'sessions'])->get()
            ->each(fn ($c) => $c->setAttribute('student_count', $c->classroom->students()->count()))
            ->sortBy(fn ($c) => $c->classroom->name.$c->subject->name)->groupBy(fn ($c) => $c->classroom->term->name)
            ->sortByDesc(fn ($group) => $group->first()->classroom->term->starts_on);

        return view('teacher.courses', ['terms' => $courses]);
    }

    public function show(Course $course)
    {
        $this->authorize('manage', $course);
        $tab = in_array(request('tab'), ['materi', 'tugas', 'pengumuman', 'absensi', 'ujian', 'siswa'], true) ? request('tab') : 'materi';
        $roster = $course->roster();

        return view('teacher.course', [
            'course' => $course->load('subject', 'classroom.term', 'schedules'),
            'tab' => $tab, 'roster' => $roster,
            'materials' => $tab === 'materi' ? $course->materials()->withCount('attachments')->latest()->get() : collect(),
            'assignments' => $tab === 'tugas' ? $course->assignments()->withCount([
                'submissions as submitted_count' => fn ($q) => $q->where('latest_version', '>', 0),
                'submissions as graded_count' => fn ($q) => $q->whereNotNull('graded_at')->whereColumn('graded_version', 'latest_version'),
            ])->latest()->get() : collect(),
            'announcements' => $tab === 'pengumuman' ? $course->announcements()->latest()->get() : collect(),
            'sessions' => $tab === 'absensi' ? $course->sessions()->with('records')->latest('starts_at')->get() : collect(),
            'exams' => $tab === 'ujian' ? $course->exams()->latest('starts_at')->get() : collect(),
            'marks' => $tab === 'siswa' ? AttendanceRecord::whereIn('session_id', $course->sessions()->select('id'))->get()->groupBy('student_id') : collect(),
            'defaults' => ['late' => Settings::int('attendance_late_minutes'), 'duration' => Settings::int('attendance_duration_minutes')],
        ]);
    }

    public static function activeCourses($teacher)
    {
        return $teacher->courses()->with('subject', 'classroom')->whereHas('classroom.term', fn ($q) => $q->where('is_active', true))->get()
            ->sortBy(fn ($c) => $c->classroom->name.$c->subject->name, SORT_NATURAL)->values();
    }
}
