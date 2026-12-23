<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Services\ExamService;
use App\Support\Metric;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExamController extends Controller
{
    public function __construct(private ExamService $exams) {}

    public function index()
    {
        $student = $this->student();
        $this->exams->finalizeExpired(null, $student);
        $exams = Exam::forStudent($student)->with(['subject', 'attempts' => fn ($q) => $q->where('student_id', $student->id)->orderBy('attempt_no'),
            'reschedules' => fn ($q) => $q->where('student_id', $student->id)->whereNull('used_at')->where('ends_at', '>', now())])->orderBy('starts_at')->get();

        [$past, $upcoming] = $exams->partition(fn ($e) => $e->reschedules->isEmpty() && ! $e->attempts->contains(fn ($a) => $a->isRunning())
            && ($e->ends_at->isPast() || $e->attempts->where('kind', 'utama')->count() >= $e->max_attempts));

        return view('student.exams', ['upcoming' => $upcoming, 'past' => $past->sortByDesc('starts_at')]);
    }

    public function show(Exam $exam)
    {
        $this->authorize('take', $exam);
        $student = $this->student();
        $this->exams->finalizeExpired($exam, $student);

        return view('student.exam', [
            'exam' => $exam->load('subject', 'teacher.user')->loadCount('questions')->loadSum('questions', 'points'),
            'state' => $this->exams->availability($exam, $student),
            'attempts' => $exam->attempts()->where('student_id', $student->id)->where('status', '!=', 'berjalan')->orderBy('attempt_no')->get(),
            'types' => $exam->questions()->reorder()->selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type'),
        ]);
    }

    public function start(Request $request, Exam $exam)
    {
        $this->authorize('take', $exam);
        $request->validate(['agree' => ['accepted']], ['agree.accepted' => 'Centang dulu bahwa kamu sudah membaca aturan ujian.']);

        return redirect()->route('student.attempts.show', $this->exams->start($exam, $this->student()));
    }

    public function attempt(ExamAttempt $attempt)
    {
        $this->authorize('own', $attempt);
        if ($attempt->isRunning() && $attempt->isExpired()) {
            $this->exams->finalize($attempt, 'waktu_habis');
        }
        if (! $attempt->fresh()->isRunning()) {
            return redirect()->route('student.exams.show', $attempt->exam_id);
        }

        return view('student.attempt', [
            'exam' => $attempt->exam->load('subject'),
            'attempt' => $attempt,
            'config' => [
                'attempt' => $attempt->id,
                'now' => now()->getTimestampMs(),
                'deadline' => $attempt->deadline_at->getTimestampMs(),
                'autosave' => max(3, Settings::int('exam_autosave_seconds')) * 1000,
                'saveUrl' => route('student.attempts.save', $attempt, false),
                'submitUrl' => route('student.attempts.submit', $attempt, false),
                'doneUrl' => route('student.exams.show', $attempt->exam_id, false),
                'questions' => $this->exams->paper($attempt),
            ],
        ]);
    }

    public function save(Request $request, ExamAttempt $attempt)
    {
        $this->authorize('own', $attempt);
        $data = $request->validate($this->answerRules() + ['dropped' => ['nullable', 'integer', 'min:0', 'max:1000']]);

        // Perangkat melaporkan berapa kali penyimpanan gagal karena jaringan sebelum berhasil.
        if (($data['dropped'] ?? 0) > 0) {
            Metric::log('exam.autosave', 'network', 'retry_'.min(20, $data['dropped']));
        }

        $result = $this->exams->save($attempt, $data['answers'] ?? []);

        return response()->json(['ok' => true, 'now' => now()->getTimestampMs(), 'deadline' => $attempt->deadline_at->getTimestampMs()] + array_map(fn ($v) => (object) $v, $result));
    }

    public function submit(Request $request, ExamAttempt $attempt)
    {
        $this->authorize('own', $attempt);
        $data = $request->validate($this->answerRules());
        $done = $this->exams->submit($attempt, $data['answers'] ?? []);
        $message = $done->status === 'waktu_habis'
            ? 'Waktu habis. Jawaban terakhir yang tersimpan sudah dikumpulkan.'
            : 'Ujian terkirim. Jawabanmu sudah dikunci.';
        $request->session()->flash('ok', $message);

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'status' => $done->status, 'redirect' => route('student.exams.show', $done->exam_id, false)])
            : redirect()->route('student.exams.show', $done->exam_id);
    }

    private function answerRules(): array
    {
        return [
            'answers' => ['nullable', 'array', 'max:300'],
            'answers.*.q' => ['required', 'integer'],
            'answers.*.option' => ['nullable', 'integer'],
            'answers.*.text' => ['nullable', 'string', 'max:'.ExamService::MAX_TEXT],
            'answers.*.rev' => ['required', 'integer', 'min:1', 'max:4000000000'],
        ];
    }

    /** Gambar soal hanya untuk peserta yang sedang mengerjakan atau yang boleh melihat pembahasan. */
    public function image(ExamAttempt $attempt, ExamQuestion $question)
    {
        $this->authorize('own', $attempt);
        abort_unless($question->exam_id === $attempt->exam_id && $question->image_path, 404);
        abort_unless($attempt->isRunning() || $this->mayReview($attempt), 403);

        return Storage::disk('local')->response($question->image_path);
    }

    private function mayReview(ExamAttempt $attempt): bool
    {
        return $attempt->exam->results_published_at && $attempt->is_graded && $attempt->exam->show_review && Settings::int('exam_review_allowed') === 1;
    }

    public function result(ExamAttempt $attempt)
    {
        $this->authorize('own', $attempt);
        abort_if($attempt->isRunning() || ! $attempt->exam->results_published_at || ! $attempt->is_graded, 404);

        $review = $this->mayReview($attempt);
        $answers = $attempt->answers()->get()->keyBy('exam_question_id');
        $questions = $review ? $attempt->exam->questions()->with('options')->get()->keyBy('id') : collect();

        return view('student.result', [
            'attempt' => $attempt, 'exam' => $attempt->exam->load('subject'), 'review' => $review, 'answers' => $answers,
            'questions' => collect($attempt->question_order)->map(fn ($id) => $questions->get($id))->filter(),
            'essays' => $review ? collect() : $attempt->answers()->with('question')->whereNotNull('feedback')->get(),
        ]);
    }
}
