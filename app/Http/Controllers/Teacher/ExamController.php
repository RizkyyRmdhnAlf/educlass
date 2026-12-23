<?php

namespace App\Http\Controllers\Teacher;

use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAccessGrant;
use App\Models\ExamAttempt;
use App\Models\ExamPeriod;
use App\Models\ExamQuestion;
use App\Models\ExamReschedule;
use App\Models\Student;
use App\Models\User;
use App\Services\ExamService;
use App\Support\Audit;
use App\Support\Csv;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExamController extends Controller
{
    public function __construct(private ExamService $exams) {}

    public function index()
    {
        return view('teacher.exams', ['exams' => $this->teacher()->exams()->with('subject', 'courses.classroom')->withCount('questions')->latest('id')->paginate(20)]);
    }

    public function create()
    {
        return $this->form(new Exam(['duration_minutes' => 90, 'max_attempts' => 1, 'shuffle_questions' => true, 'shuffle_options' => true]));
    }

    public function edit(Exam $exam)
    {
        $this->authorize('manage', $exam);
        $this->exams->assertEditable($exam);

        return $this->form($exam->load('courses'));
    }

    private function form(Exam $exam)
    {
        return view('teacher.exam-form', [
            'exam' => $exam, 'courses' => CourseController::activeCourses($this->teacher())->groupBy('subject_id'),
            'periods' => ExamPeriod::whereHas('term', fn ($q) => $q->where('is_active', true))->orderBy('starts_at')->get(),
            'periodRequired' => Settings::int('exam_require_period') === 1, 'reviewAllowed' => Settings::int('exam_review_allowed') === 1,
        ]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new Exam(['teacher_id' => $this->teacher()->id]));
    }

    public function update(Request $request, Exam $exam)
    {
        $this->authorize('manage', $exam);
        $this->exams->assertEditable($exam);

        return $this->save($request, $exam);
    }

    private function save(Request $request, Exam $exam)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'course_ids' => ['required', 'array', 'min:1'], 'course_ids.*' => ['integer'],
            'exam_period_id' => ['nullable', 'integer', 'exists:exam_periods,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:5'],
        ], ['course_ids.required' => 'Pilih minimal satu kelas peserta.']);

        $courses = $this->teacher()->courses()->whereIn('id', $data['course_ids'])->get();
        if ($courses->count() !== count(array_unique($data['course_ids'])) || $courses->pluck('subject_id')->unique()->count() !== 1) {
            throw ValidationException::withMessages(['course_ids' => 'Pilih kelas yang kamu ampu dari satu mata pelajaran yang sama.']);
        }
        $subject = $courses->first()->subject_id;
        if ($exam->exists && $exam->subject_id !== $subject && $exam->questions()->exists()) {
            throw ValidationException::withMessages(['course_ids' => 'Mapel tidak bisa diganti karena ujian sudah berisi soal.']);
        }

        // Ujian yang sudah dijadwalkan tetap harus memenuhi aturan jadwal setelah diubah.
        $period = isset($data['exam_period_id']) ? ExamPeriod::find($data['exam_period_id']) : null;
        if ($exam->published_at && $period && (strtotime($data['starts_at']) < $period->starts_at->getTimestamp() || strtotime($data['ends_at']) > $period->ends_at->getTimestamp())) {
            throw ValidationException::withMessages(['starts_at' => 'Jadwal ujian berada di luar periode '.$period->name.'.']);
        }

        $exam->fill([
            'subject_id' => $subject, 'title' => $data['title'], 'instructions' => $data['instructions'] ?? null, 'exam_period_id' => $period?->id,
            'starts_at' => $data['starts_at'], 'ends_at' => $data['ends_at'], 'duration_minutes' => $data['duration_minutes'], 'max_attempts' => $data['max_attempts'],
            'shuffle_questions' => $request->boolean('shuffle_questions'), 'shuffle_options' => $request->boolean('shuffle_options'),
            'show_review' => $request->boolean('show_review') && Settings::int('exam_review_allowed') === 1,
        ])->save();
        $exam->courses()->sync($courses->pluck('id'));

        return redirect()->route('teacher.exams.show', $exam)->with('ok', 'Pengaturan ujian disimpan.');
    }

    public function show(Exam $exam)
    {
        $this->authorize('manage', $exam);
        $this->exams->finalizeExpired($exam);
        $exam->load('subject', 'courses.classroom', 'period', 'questions.options', 'reschedules.student.user', 'grants.user');
        $used = $exam->questions->pluck('question_id')->filter();

        return view('teacher.exam', [
            'exam' => $exam, 'state' => $exam->state(), 'locked' => $exam->isLocked(),
            'bank' => $exam->isLocked() ? collect() : $this->teacher()->questions()->where('subject_id', $exam->subject_id)->whereNull('archived_at')->whereNotIn('id', $used)->latest('id')->get(),
            'participants' => $this->participants($exam),
            'admins' => User::where('role', 'admin')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    private function participants(Exam $exam)
    {
        $students = Student::with('user')->whereIn('id', $exam->studentIds()->merge($exam->attempts()->pluck('student_id'))->unique())->get();
        $attempts = $exam->attempts()->withCount(['answers as answered_count' => fn ($q) => $q->where(fn ($w) => $w->whereNotNull('option_id')->orWhere('text', '!=', ''))])->orderBy('attempt_no')->get()->groupBy('student_id');
        $classes = collect();
        foreach ($exam->courses as $course) {
            foreach ($course->classroom->enrollments()->whereNull('left_at')->pluck('student_id') as $id) {
                $classes[$id] = $course->classroom->name;
            }
        }

        return $students->map(fn ($s) => (object) [
            'student' => $s, 'class' => $classes[$s->id] ?? 'Pindah kelas',
            'attempts' => $attempts->get($s->id, collect()), 'last' => $attempts->get($s->id)?->last(),
        ])->sortBy(fn ($p) => $p->class.'|'.$p->student->user->name, SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    /** Data pemantauan langsung. */
    public function monitor(Exam $exam)
    {
        $this->authorize('manage', $exam);
        $this->exams->finalizeExpired($exam);

        return response()->json(['state' => $exam->state(), 'rows' => $this->participants($exam)->map(fn ($p) => [
            'student' => $p->student->id, 'status' => $p->last?->status ?? 'belum', 'answered' => $p->last?->answered_count ?? 0,
        ])]);
    }

    public function addQuestions(Request $request, Exam $exam)
    {
        $this->authorize('manage', $exam);
        $data = $request->validate(['questions' => ['required', 'array'], 'questions.*' => ['integer']], ['questions.required' => 'Centang soal yang ingin ditambahkan.']);
        $count = $this->exams->addQuestions($exam, $data['questions']);

        return back()->with('ok', "{$count} soal ditambahkan ke ujian.");
    }

    public function updateQuestion(Request $request, Exam $exam, ExamQuestion $question)
    {
        $this->authorize('manage', $exam);
        abort_unless($question->exam_id === $exam->id, 404);
        $this->exams->assertEditable($exam);

        switch ($request->validate(['do' => ['required', 'in:points,remove,refresh,up,down']])['do']) {
            case 'points':
                $question->update($request->validate(['points' => ['required', 'numeric', 'min:0.25', 'max:100']]));
                break;
            case 'remove':
                if ($exam->published_at && $exam->questions()->count() === 1) {
                    throw new RuleViolation('last_question', 'Ujian yang sudah dijadwalkan harus punya minimal satu soal.');
                }
                $question->delete();
                break;
            case 'refresh':
                $this->exams->refreshFromBank($question);
                break;
            default:
                $up = $request->input('do') === 'up';
                $other = $exam->questions()->reorder()->where('position', $up ? '<' : '>', $question->position)->orderBy('position', $up ? 'desc' : 'asc')->first();
                if ($other) {
                    [$a, $b] = [$question->position, $other->position];
                    $question->update(['position' => $b]);
                    $other->update(['position' => $a]);
                }
        }

        return redirect()->to(route('teacher.exams.show', $exam).'#soal')->with('ok', 'Daftar soal diperbarui.');
    }

    public function image(Exam $exam, ExamQuestion $question)
    {
        $this->authorize('readAnswers', $exam);
        abort_unless($question->exam_id === $exam->id && $question->image_path, 404);

        return Storage::disk('local')->response($question->image_path);
    }

    public function publish(Exam $exam)
    {
        $this->authorize('manage', $exam);
        $this->exams->publish($exam);

        return back()->with('ok', 'Ujian dijadwalkan. Siswa sudah bisa melihat jadwalnya.');
    }

    public function unpublish(Exam $exam)
    {
        $this->authorize('manage', $exam);
        $this->exams->assertEditable($exam);
        $exam->update(['published_at' => null]);
        Audit::log('ujian.batalkan_jadwal', $exam, "Membatalkan jadwal {$exam->title}");

        return back()->with('ok', 'Jadwal dibatalkan. Ujian kembali menjadi draf.');
    }

    public function destroy(Exam $exam)
    {
        $this->authorize('manage', $exam);
        if ($exam->published_at || $exam->attempts()->exists()) {
            throw new RuleViolation('not_draft', 'Hanya ujian berstatus draf yang bisa dihapus.');
        }
        $exam->delete();

        return redirect()->route('teacher.exams.index')->with('ok', 'Draf ujian dihapus.');
    }

    public function attempt(ExamAttempt $attempt)
    {
        $this->authorize('manage', $attempt->exam);
        abort_if($attempt->isRunning(), 409, 'Siswa masih mengerjakan ujian ini.');
        $attempt->load('student.user', 'exam.subject', 'exam.questions.options');
        $queue = $attempt->exam->attempts()->where('status', '!=', 'berjalan')->where('is_graded', false)->where('id', '!=', $attempt->id)->orderBy('id')->pluck('id');

        return view('teacher.attempt', ['attempt' => $attempt, 'exam' => $attempt->exam, 'answers' => $attempt->answers()->get()->keyBy('exam_question_id'), 'nextId' => $queue->first(), 'remaining' => $queue->count(), 'readonly' => false]);
    }

    public function grade(Request $request, ExamAttempt $attempt)
    {
        $this->authorize('manage', $attempt->exam);
        $data = $request->validate(['grades' => ['required', 'array'], 'grades.*.points' => ['nullable', 'numeric', 'min:0'], 'grades.*.feedback' => ['nullable', 'string', 'max:5000']]);
        $this->exams->gradeEssays($attempt, $data['grades'], $request->user());

        $next = $request->input('next');

        return ($next && $attempt->exam->attempts()->whereKey($next)->exists() ? redirect()->route('teacher.attempts.show', $next) : redirect()->to(route('teacher.exams.show', $attempt->exam_id).'#peserta'))
            ->with('ok', 'Penilaian esai disimpan.');
    }

    public function publishResults(Exam $exam)
    {
        $this->authorize('manage', $exam);
        $this->exams->publishResults($exam);

        return back()->with('ok', 'Hasil ujian diterbitkan ke siswa.');
    }

    public function withdrawResults(Exam $exam)
    {
        $this->authorize('manage', $exam);
        $exam->update(['results_published_at' => null]);
        Audit::log('ujian.tarik_hasil', $exam, "Menarik hasil {$exam->title}");

        return back()->with('ok', 'Hasil ditarik. Siswa tidak lagi melihat nilainya.');
    }

    public function reschedule(Request $request, Exam $exam)
    {
        $this->authorize('manage', $exam);
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'kind' => ['required', 'in:susulan,pemulihan'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at', 'after:now'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);
        abort_unless($exam->published_at !== null, 409);
        $this->exams->reschedule($exam, Student::with('user')->findOrFail($data['student_id']), $data, $request->user());

        return redirect()->to(route('teacher.exams.show', $exam).'#susulan')->with('ok', 'Jadwal ulang disimpan dan siswa sudah diberi tahu.');
    }

    public function cancelReschedule(ExamReschedule $reschedule)
    {
        $this->authorize('manage', $reschedule->exam);
        abort_if($reschedule->used_at !== null, 409, 'Jadwal ulang ini sudah dipakai.');
        Audit::log('ujian.batal_jadwal_ulang', $reschedule->exam, "Membatalkan {$reschedule->kind} {$reschedule->student->user->name}");
        $reschedule->delete();

        return back()->with('ok', 'Jadwal ulang dibatalkan.');
    }

    /** Memberi admin wewenang khusus membaca isi jawaban ujian ini. */
    public function grant(Request $request, Exam $exam)
    {
        $this->authorize('manage', $exam);
        $data = $request->validate(['user_id' => ['required', 'integer'], 'reason' => ['required', 'string', 'min:5', 'max:500'], 'days' => ['required', 'integer', 'min:1', 'max:30']]);
        $admin = User::where('role', 'admin')->findOrFail($data['user_id']);
        $exam->grants()->create(['user_id' => $admin->id, 'granted_by' => $request->user()->id, 'reason' => $data['reason'], 'expires_at' => now()->addDays((int) $data['days'])]);
        Audit::log('ujian.beri_akses', $exam, "Memberi {$admin->name} akses baca jawaban {$exam->title} selama {$data['days']} hari", [], $data['reason']);

        return redirect()->to(route('teacher.exams.show', $exam).'#akses')->with('ok', "{$admin->name} bisa membaca jawaban ujian ini selama {$data['days']} hari.");
    }

    public function revoke(ExamAccessGrant $grant)
    {
        $this->authorize('manage', $grant->exam);
        Audit::log('ujian.cabut_akses', $grant->exam, "Mencabut akses baca {$grant->user->name}");
        $grant->delete();

        return back()->with('ok', 'Akses dicabut.');
    }

    public function csv(Exam $exam)
    {
        $this->authorize('manage', $exam);
        $exam->load('courses.classroom');

        return Csv::download(Str::slug('hasil '.$exam->title).'.csv', ['NIS', 'Nama', 'Kelas', 'Status', 'Percobaan', 'Poin', 'Total poin', 'Nilai'],
            $this->participants($exam)->map(fn ($p) => [
                $p->student->nis, $p->student->user->name, $p->class,
                ['berjalan' => 'Mengerjakan', 'dikirim' => 'Dikirim', 'waktu_habis' => 'Waktu habis'][$p->last?->status] ?? 'Tidak mengerjakan',
                $p->last ? ExamAttempt::KINDS[$p->last->kind] : '', $p->last?->points_earned, $p->last?->points_total, $p->last?->score ?? ($p->last ? 'Belum final' : ''),
            ]));
    }
}
