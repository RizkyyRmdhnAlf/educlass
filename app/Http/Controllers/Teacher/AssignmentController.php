<?php

namespace App\Http\Controllers\Teacher;

use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Attachment;
use App\Models\Course;
use App\Models\Submission;
use App\Support\Audit;
use App\Support\Notifier;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssignmentController extends Controller
{
    public function create(Course $course)
    {
        $this->authorize('manage', $course);

        return $this->form(new Assignment(['course_id' => $course->id, 'weight' => 1, 'allow_resubmit' => true, 'allow_late' => true]), $course);
    }

    public function edit(Assignment $assignment)
    {
        $this->authorize('manage', $assignment);

        return $this->form($assignment, $assignment->course);
    }

    private function form(Assignment $assignment, Course $course)
    {
        return view('teacher.assignment-form', ['assignment' => $assignment, 'course' => $course->load('subject', 'classroom'), 'maxMb' => Uploads::limitMb(), 'types' => Uploads::types()]);
    }

    public function store(Request $request, Course $course)
    {
        $this->authorize('manage', $course);

        return $this->save($request, new Assignment(['course_id' => $course->id]));
    }

    public function update(Request $request, Assignment $assignment)
    {
        $this->authorize('manage', $assignment);

        return $this->save($request, $assignment);
    }

    private function save(Request $request, Assignment $assignment)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'instructions' => ['required', 'string', 'max:20000'],
            'due_at' => ['nullable', 'date'],
            'weight' => ['required', 'integer', 'min:1', 'max:100'],
            'files' => ['nullable', 'array', 'max:5'], 'files.*' => Uploads::rules(),
            'remove' => ['nullable', 'array'], 'remove.*' => ['integer'],
        ]);
        $publish = $request->boolean('publish');
        if (! $publish && $assignment->exists && $assignment->submissions()->where('latest_version', '>', 0)->exists()) {
            throw new RuleViolation('has_submissions', 'Tugas ini sudah punya pengumpulan, jadi tidak bisa dikembalikan menjadi draf.');
        }

        $first = $publish && ! $assignment->published_at;
        DB::transaction(function () use ($request, $assignment, $data, $publish) {
            $assignment->fill([
                'title' => $data['title'], 'instructions' => $data['instructions'], 'due_at' => $data['due_at'] ?? null, 'weight' => $data['weight'],
                'allow_resubmit' => $request->boolean('allow_resubmit'), 'allow_late' => $request->boolean('allow_late'),
                'published_at' => $publish ? ($assignment->published_at ?? now()) : null,
            ])->save();
            foreach ($request->file('files', []) as $file) {
                Uploads::attach($assignment, $file, $request->user()->id);
            }
        });
        if (! empty($data['remove'])) {
            Attachment::whereMorphedTo('attachable', $assignment)->whereIn('id', $data['remove'])->get()->each(fn ($a) => Uploads::delete($a));
        }
        if ($first) {
            $course = $assignment->course()->with('subject')->first();
            $due = $assignment->fresh()->due_at;
            Notifier::toClasses([$course->class_id], 'tugas', "Tugas baru: {$assignment->title}",
                $course->subject->name.($due ? ', tenggat '.$due->translatedFormat('j F').' pukul '.$due->format('H.i') : ''), route('student.assignments.show', $assignment, false));
        }

        return redirect()->route('teacher.assignments.show', $assignment)->with('ok', $publish ? 'Tugas diterbitkan.' : 'Tugas disimpan sebagai draf. Siswa belum bisa melihatnya.');
    }

    public function show(Assignment $assignment)
    {
        $this->authorize('manage', $assignment);

        return view('teacher.assignment', [
            'assignment' => $assignment->load('course.subject', 'course.classroom', 'attachments'),
            'roster' => $assignment->course->roster(),
            'submissions' => $assignment->submissions()->with('versions')->get()->keyBy('student_id'),
        ]);
    }

    public function destroy(Assignment $assignment)
    {
        $this->authorize('manage', $assignment);
        if ($assignment->submissions()->where('latest_version', '>', 0)->exists()) {
            throw new RuleViolation('has_submissions', 'Tugas yang sudah punya pengumpulan tidak bisa dihapus.');
        }
        $assignment->submissions()->delete();
        $assignment->attachments->each(fn ($a) => Uploads::delete($a));
        $course = $assignment->course_id;
        $assignment->delete();

        return redirect()->route('teacher.courses.show', [$course, 'tab' => 'tugas'])->with('ok', 'Tugas dihapus.');
    }

    public function submission(Submission $submission)
    {
        $this->authorize('grade', $submission);
        $submission->load('versions.attachments', 'student.user', 'assignment.course.subject', 'assignment.course.classroom');
        $queue = $submission->assignment->submissions()->where('latest_version', '>', 0)->where('id', '!=', $submission->id)
            ->where(fn ($q) => $q->whereNull('graded_at')->orWhereColumn('graded_version', '<', 'latest_version'))->orderBy('submitted_at')->pluck('id');

        return view('teacher.submission', ['submission' => $submission, 'nextId' => $queue->first(), 'remaining' => $queue->count()]);
    }

    public function grade(Request $request, Submission $submission)
    {
        $this->authorize('grade', $submission);
        $data = $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:100'],
            'feedback' => ['nullable', 'string', 'max:5000'],
            'version' => ['required', 'integer', 'min:1'],
        ]);
        if ((int) $data['version'] !== $submission->latest_version) {
            throw new RuleViolation('newer_version', 'Siswa baru saja mengirim versi baru. Halaman sudah dimuat ulang; periksa versi terbarunya dulu.', 409);
        }

        $before = $submission->score;
        $wasPublished = $submission->isGradePublished();
        $publish = $request->boolean('publish') || $wasPublished;
        $submission->update([
            'score' => $data['score'], 'feedback' => $data['feedback'] ?? null, 'graded_by' => $request->user()->id, 'graded_at' => now(),
            'graded_version' => $submission->latest_version, 'grade_published_at' => $publish ? ($submission->grade_published_at ?? now()) : null,
        ]);
        if ($before !== null && (float) $before !== (float) $data['score']) {
            Audit::log('tugas.ubah_nilai', $submission, "Mengubah nilai {$submission->student->user->name} pada {$submission->assignment->title}", ['score' => [$before, (float) $data['score']]]);
        }
        if ($publish && ! $wasPublished) {
            $this->notifyGrades($submission->assignment, [$submission->student_id]);
        }

        $next = $request->input('next');

        return ($next && $submission->assignment->submissions()->whereKey($next)->exists() ? redirect()->route('teacher.submissions.show', $next) : redirect()->route('teacher.assignments.show', $submission->assignment_id))
            ->with('ok', "Nilai {$submission->student->user->name} ".($publish ? 'diterbitkan.' : 'disimpan. Siswa belum melihatnya.'));
    }

    public function publishGrades(Assignment $assignment)
    {
        $this->authorize('manage', $assignment);
        $ready = $assignment->submissions()->whereNotNull('graded_at')->whereNull('grade_published_at')->get();
        $assignment->submissions()->whereIn('id', $ready->pluck('id'))->update(['grade_published_at' => now()]);
        $this->notifyGrades($assignment, $ready->pluck('student_id'));
        if ($ready->isNotEmpty()) {
            Audit::log('tugas.terbitkan_nilai', $assignment, "Menerbitkan {$ready->count()} nilai {$assignment->title}");
        }

        return back()->with($ready->isEmpty() ? 'error' : 'ok', $ready->isEmpty() ? 'Belum ada nilai baru untuk diterbitkan.' : "{$ready->count()} nilai diterbitkan.");
    }

    private function notifyGrades(Assignment $assignment, iterable $studentIds): void
    {
        Notifier::toStudents($studentIds, 'nilai', "Nilai terbit: {$assignment->title}", null, route('student.assignments.show', $assignment, false));
    }
}
