<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Material;
use App\Models\Submission;
use App\Services\SubmissionService;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CourseController extends Controller
{
    public function index()
    {
        $courses = $this->student()->courses()->with('subject', 'classroom.term', 'teacher.user')
            ->withCount(['materials' => fn ($q) => $q->published(), 'assignments' => fn ($q) => $q->published()])->get()
            ->sortBy('subject.name')->groupBy(fn ($c) => $c->classroom->term->is_active ? 'aktif' : 'lama');

        return view('student.courses', ['courses' => $courses]);
    }

    public function show(Course $course)
    {
        $this->authorize('attend', $course);
        $student = $this->student();

        return view('student.course', [
            'course' => $course->load('subject', 'classroom', 'teacher.user', 'schedules'),
            'materials' => $course->materials()->published()->withCount('attachments')->latest('published_at')->get(),
            'assignments' => $course->assignments()->published()->with(['submissions' => fn ($q) => $q->where('student_id', $student->id)])->orderByRaw('due_at is null')->orderByDesc('due_at')->get(),
            'announcements' => $course->announcements()->published()->latest('published_at')->get(),
            'exams' => $course->exams()->whereNotNull('published_at')->orderByDesc('starts_at')->get(),
        ]);
    }

    public function material(Material $material)
    {
        $this->authorize('view', $material);

        return view('student.material', ['material' => $material->load('attachments', 'course.subject')]);
    }

    public function assignments()
    {
        $student = $this->student();
        $all = Assignment::published()->with(['course.subject', 'submissions' => fn ($q) => $q->where('student_id', $student->id)])
            ->whereIn('course_id', $student->courses()->pluck('id'))->orderByRaw('due_at is null')->orderBy('due_at')->get();
        [$done, $todo] = $all->partition(fn ($a) => ($a->submissions->first()?->latest_version ?? 0) > 0);

        return view('student.assignments', ['todo' => $todo, 'done' => $done->sortByDesc(fn ($a) => $a->submissions->first()->submitted_at)]);
    }

    public function assignment(Assignment $assignment)
    {
        $this->authorize('view', $assignment);
        $submission = Submission::with('versions.attachments')->where('assignment_id', $assignment->id)->where('student_id', $this->student()->id)->first();

        return view('student.assignment', [
            'assignment' => $assignment->load('attachments', 'course.subject'),
            'submission' => $submission,
            'key' => (string) Str::uuid(),
            'canSubmit' => (! $assignment->isPastDue() || $assignment->allow_late) && (($submission->latest_version ?? 0) === 0 || $assignment->allow_resubmit),
            'maxMb' => Uploads::limitMb(), 'types' => Uploads::types(),
        ]);
    }

    public function submit(Request $request, Assignment $assignment, SubmissionService $service)
    {
        $this->authorize('view', $assignment);
        $data = $request->validate([
            'text' => ['nullable', 'string', 'max:50000', 'required_without:files'],
            'files' => ['nullable', 'array', 'max:5'], 'files.*' => Uploads::rules(),
            'key' => ['required', 'string', 'max:60'],
        ], ['text.required_without' => 'Isi jawaban teks atau lampirkan minimal satu berkas.']);

        $version = $service->submit($assignment, $this->student(), $data['text'] ?? null, $request->file('files', []), $data['key']);

        return redirect()->route('student.assignments.show', $assignment)
            ->with('ok', "Tugas terkumpul. Nomor tanda terima {$version->receipt}, ".$version->submitted_at->translatedFormat('j F').' pukul '.$version->submitted_at->format('H.i').'.');
    }

    /** Nilai tugas dan ujian yang sudah diterbitkan, per mapel. */
    public function grades()
    {
        $student = $this->student();
        $submissions = Submission::with('assignment.course.subject')->where('student_id', $student->id)
            ->whereNotNull('graded_at')->whereNotNull('grade_published_at')->get();
        $attempts = $student->attempts()->with('exam.subject')->where('status', '!=', 'berjalan')->where('is_graded', true)
            ->whereHas('exam', fn ($q) => $q->whereNotNull('results_published_at'))->orderBy('attempt_no')->get()->keyBy('exam_id');
        $attendance = AttendanceRecord::with('session.course.subject')->where('student_id', $student->id)->get();

        $subjects = $submissions->map(fn ($s) => $s->assignment->course->subject->name)
            ->concat($attempts->map(fn ($a) => $a->exam->subject->name))->concat($attendance->map(fn ($r) => $r->session->course->subject->name))
            ->unique()->sort()->values()->map(function ($name) use ($submissions, $attempts, $attendance) {
                $tasks = $submissions->filter(fn ($s) => $s->assignment->course->subject->name === $name)->sortByDesc('grade_published_at')->values();
                $weights = $tasks->sum(fn ($s) => $s->assignment->weight);

                return [
                    'name' => $name,
                    'tasks' => $tasks,
                    'exams' => $attempts->filter(fn ($a) => $a->exam->subject->name === $name)->values(),
                    'average' => $weights > 0 ? round($tasks->sum(fn ($s) => $s->score * $s->assignment->weight) / $weights, 1) : null,
                    'marks' => $attendance->filter(fn ($r) => $r->session->course->subject->name === $name)->sortBy('session.starts_at')->values(),
                ];
            });

        return view('student.grades', ['subjects' => $subjects]);
    }
}
