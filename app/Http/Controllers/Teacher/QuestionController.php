<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Subject;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QuestionController extends Controller
{
    private function subjects()
    {
        $teacher = $this->teacher();

        return Subject::whereIn('id', $teacher->courses()->select('subject_id'))->orWhereIn('id', $teacher->questions()->select('subject_id'))->orderBy('name')->get();
    }

    public function index(Request $request)
    {
        $filters = $request->validate(['mapel' => ['nullable', 'integer'], 'jenis' => ['nullable', 'in:pilihan,esai'], 'cari' => ['nullable', 'string', 'max:80']]);
        $questions = $this->teacher()->questions()->with('subject', 'options')->whereNull('archived_at')
            ->when($filters['mapel'] ?? null, fn ($q, $v) => $q->where('subject_id', $v))
            ->when($filters['jenis'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($filters['cari'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->whereLike('body', "%{$v}%")->orWhereLike('topic', "%{$v}%")))
            ->latest('id')->paginate(20)->withQueryString();

        return view('teacher.questions', ['questions' => $questions, 'subjects' => $this->subjects()]);
    }

    public function create(Request $request)
    {
        return $this->form(new Question(['type' => $request->query('jenis') === 'esai' ? 'esai' : 'pilihan', 'points' => 1, 'subject_id' => $request->integer('mapel') ?: null]));
    }

    public function edit(Question $question)
    {
        $this->authorize('manage', $question);

        return $this->form($question->load('options'));
    }

    private function form(Question $question)
    {
        return view('teacher.question-form', ['question' => $question, 'subjects' => $this->subjects(), 'maxMb' => Uploads::limitMb()]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new Question(['teacher_id' => $this->teacher()->id]));
    }

    public function update(Request $request, Question $question)
    {
        $this->authorize('manage', $question);

        return $this->save($request, $question);
    }

    private function save(Request $request, Question $question)
    {
        $data = $request->validate([
            'subject_id' => ['required', Rule::in($this->subjects()->pluck('id'))],
            'type' => ['required', Rule::in(array_keys(Question::TYPES))],
            'topic' => ['nullable', 'string', 'max:80'],
            'body' => ['required', 'string', 'max:10000'],
            'explanation' => ['nullable', 'string', 'max:10000'],
            'points' => ['required', 'numeric', 'min:0.25', 'max:100'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:'.(min(4, Uploads::limitMb()) * 1024)],
            'options' => ['exclude_unless:type,pilihan', 'array', 'max:5'],
            'options.*' => ['nullable', 'string', 'max:2000'],
            'correct' => ['exclude_unless:type,pilihan', 'required', 'integer', 'between:0,4'],
        ], ['correct.required' => 'Pilih satu jawaban yang benar.']);

        $options = collect($data['options'] ?? [])->map(fn ($v) => trim((string) $v))->filter(fn ($v) => $v !== '');
        if ($data['type'] === 'pilihan') {
            if ($options->count() < 2) {
                throw ValidationException::withMessages(['options' => 'Isi minimal dua pilihan jawaban.']);
            }
            if (! $options->has((int) $data['correct'])) {
                throw ValidationException::withMessages(['correct' => 'Kunci jawaban menunjuk pilihan yang masih kosong.']);
            }
        }

        DB::transaction(function () use ($request, $question, $data, $options) {
            // Gambar lama tidak dihapus karena mungkin dipakai salinan soal di ujian.
            $image = match (true) {
                $request->hasFile('image') => Uploads::store($request->file('image'), 'soal'),
                $request->boolean('remove_image') => null,
                default => $question->image_path,
            };
            $question->fill(['subject_id' => $data['subject_id'], 'type' => $data['type'], 'topic' => $data['topic'] ?? null, 'body' => $data['body'],
                'explanation' => $data['explanation'] ?? null, 'points' => $data['points'], 'image_path' => $image])->save();
            $question->options()->delete();
            if ($data['type'] === 'pilihan') {
                $position = 0;
                foreach ($options as $i => $body) {
                    $question->options()->create(['position' => ++$position, 'body' => $body, 'is_correct' => $i === (int) $data['correct']]);
                }
            }
        });

        return $request->boolean('another')
            ? redirect()->route('teacher.questions.create', ['mapel' => $question->subject_id, 'jenis' => $question->type])->with('ok', 'Soal disimpan. Lanjut ke soal berikutnya.')
            : redirect()->route('teacher.questions.index', ['mapel' => $question->subject_id])->with('ok', 'Soal disimpan ke bank soal.');
    }

    public function image(Question $question)
    {
        $this->authorize('manage', $question);
        abort_unless($question->image_path, 404);

        return Storage::disk('local')->response($question->image_path);
    }

    /** Soal diarsipkan, bukan dihapus, supaya riwayat ujian tetap utuh. */
    public function destroy(Question $question)
    {
        $this->authorize('manage', $question);
        $question->update(['archived_at' => now()]);

        return back()->with('ok', 'Soal dihapus dari bank. Ujian yang sudah memakainya tidak berubah.');
    }
}
