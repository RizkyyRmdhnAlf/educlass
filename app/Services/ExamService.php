<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\ExamReschedule;
use App\Models\Question;
use App\Models\Student;
use App\Models\User;
use App\Support\Audit;
use App\Support\Metric;
use App\Support\Notifier;
use App\Support\Settings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class ExamService
{
    public const MAX_TEXT = 20000;

    // ---------------------------------------------------------------- Penyusunan

    /** Menyalin soal dari bank ke ujian (snapshot). */
    public function addQuestions(Exam $exam, iterable $questionIds): int
    {
        $this->assertEditable($exam);

        return DB::transaction(function () use ($exam, $questionIds) {
            $position = (int) $exam->questions()->max('position');
            $already = $exam->questions()->pluck('question_id')->all();
            $added = 0;
            $bank = Question::with('options')->whereIn('id', collect($questionIds)->all())
                ->where('teacher_id', $exam->teacher_id)->where('subject_id', $exam->subject_id)->orderBy('id')->get();

            foreach ($bank as $question) {
                if (in_array($question->id, $already, true)) {
                    continue;
                }
                $copy = $exam->questions()->create(['question_id' => $question->id, 'position' => ++$position] + $this->snapshot($question));
                $this->copyOptions($question, $copy);
                $added++;
            }

            return $added;
        });
    }

    /** Mengambil ulang isi soal dari bank selama ujian belum dimulai. */
    public function refreshFromBank(ExamQuestion $copy): void
    {
        $this->assertEditable($copy->exam);
        $question = Question::with('options')->find($copy->question_id);
        if (! $question) {
            throw new RuleViolation('bank_missing', 'Soal asal sudah tidak ada di bank soal.');
        }

        DB::transaction(function () use ($copy, $question) {
            $copy->update($this->snapshot($question));
            $copy->options()->delete();
            $this->copyOptions($question, $copy);
        });
    }

    private function snapshot(Question $q): array
    {
        return ['type' => $q->type, 'body' => $q->body, 'explanation' => $q->explanation, 'image_path' => $q->image_path, 'points' => $q->points];
    }

    private function copyOptions(Question $from, ExamQuestion $to): void
    {
        foreach ($from->options as $option) {
            $to->options()->create(['position' => $option->position, 'body' => $option->body, 'is_correct' => $option->is_correct]);
        }
    }

    public function assertEditable(Exam $exam): void
    {
        if ($exam->isLocked()) {
            throw new RuleViolation('exam_locked', 'Ujian sudah dimulai, jadi soal dan aturannya terkunci. Gunakan susulan untuk siswa tertentu.', 409);
        }
    }

    public function publish(Exam $exam): void
    {
        if ($exam->published_at) {
            return;
        }
        $exam->load('questions.options', 'courses', 'period');

        $problem = match (true) {
            $exam->questions->isEmpty() => 'Tambahkan minimal satu soal sebelum menjadwalkan ujian.',
            $exam->courses->isEmpty() => 'Pilih minimal satu kelas peserta.',
            ! $exam->starts_at || ! $exam->ends_at || $exam->ends_at->lte($exam->starts_at) => 'Waktu selesai harus setelah waktu mulai.',
            $exam->ends_at->isPast() => 'Waktu selesai ujian sudah lewat. Atur ulang jadwalnya.',
            $exam->questions->contains(fn ($q) => $q->type === 'pilihan' && ($q->options->count() < 2 || $q->options->where('is_correct', true)->count() !== 1)) => 'Ada soal pilihan ganda yang belum punya tepat satu kunci jawaban.',
            (bool) Settings::int('exam_require_period') && ! $exam->period => 'Sekolah mewajibkan ujian berada dalam periode ujian. Pilih periodenya dulu.',
            $exam->period && ($exam->starts_at->lt($exam->period->starts_at) || $exam->ends_at->gt($exam->period->ends_at)) => 'Jadwal ujian berada di luar periode '.$exam->period->name.'.',
            default => null,
        };
        if ($problem) {
            throw new RuleViolation('exam_invalid', $problem);
        }

        $exam->update(['published_at' => now()]);
        Audit::log('ujian.jadwalkan', $exam, "Menjadwalkan ujian {$exam->title}");
        Notifier::toClasses($exam->courses->pluck('class_id'), 'ujian', "Ujian dijadwalkan: {$exam->title}",
            $exam->starts_at->translatedFormat('l, j F').' pukul '.$exam->starts_at->format('H.i').', durasi '.$exam->duration_minutes.' menit.', route('student.exams.show', $exam, false));
    }

    // ---------------------------------------------------------------- Pengerjaan

    /**
     * Apa yang bisa dilakukan siswa sekarang.
     *
     * @return array{can: bool, reason: ?string, message: ?string, attempt: ?ExamAttempt, reschedule: ?ExamReschedule}
     */
    public function availability(Exam $exam, Student $student): array
    {
        $no = fn (string $reason, string $message) => ['can' => false, 'reason' => $reason, 'message' => $message, 'attempt' => null, 'reschedule' => null];

        if (! $exam->published_at || ! $exam->isFor($student)) {
            return $no('not_assigned', 'Ujian ini tidak dijadwalkan untukmu.');
        }

        $active = $exam->attempts()->where('student_id', $student->id)->where('status', 'berjalan')->first();
        if ($active && ! $active->isExpired()) {
            return ['can' => true, 'reason' => 'resume', 'message' => null, 'attempt' => $active, 'reschedule' => null];
        }

        $slots = $exam->reschedules()->where('student_id', $student->id)->whereNull('used_at')->where('ends_at', '>', now())->orderBy('starts_at')->get();
        if ($open = $slots->first(fn ($r) => $r->starts_at->lte(now()))) {
            return ['can' => true, 'reason' => $open->kind, 'message' => null, 'attempt' => null, 'reschedule' => $open];
        }

        $used = $exam->attempts()->where('student_id', $student->id)->where('kind', 'utama')->count();
        if (now()->gte($exam->starts_at) && now()->lt($exam->ends_at) && $used < $exam->max_attempts) {
            return ['can' => true, 'reason' => 'start', 'message' => null, 'attempt' => null, 'reschedule' => null];
        }

        if ($next = $slots->first()) {
            return $no('rescheduled', ucfirst($next->kind).' dibuka '.$next->starts_at->translatedFormat('l, j F').' pukul '.$next->starts_at->format('H.i').'.');
        }

        return match (true) {
            now()->lt($exam->starts_at) => $no('not_started', 'Ujian dibuka '.$exam->starts_at->translatedFormat('l, j F').' pukul '.$exam->starts_at->format('H.i').'.'),
            $used >= $exam->max_attempts => $no('attempts_used', 'Kamu sudah menyelesaikan ujian ini.'),
            default => $no('ended', 'Jadwal ujian sudah berakhir.'),
        };
    }

    public function start(Exam $exam, Student $student): ExamAttempt
    {
        $this->finalizeExpired($exam, $student);

        return DB::transaction(function () use ($exam, $student) {
            // Kunci baris siswa: dua klik "Mulai" bersamaan diproses berurutan dan berakhir di percobaan yang sama.
            Student::whereKey($student->id)->lockForUpdate()->first();

            $state = $this->availability($exam, $student);
            if (! $state['can']) {
                throw new RuleViolation($state['reason'], $state['message'], $state['reason'] === 'not_assigned' ? 403 : 422);
            }
            if ($state['attempt']) {
                return $state['attempt'];
            }

            $slot = $state['reschedule'];
            $source = $slot?->kind === 'pemulihan' ? ExamAttempt::with('answers')->find($slot->source_attempt_id) : null;
            $now = now();
            $deadline = $now->copy()->addMinutes($slot?->duration_minutes ?? $exam->duration_minutes)->min($slot?->ends_at ?? $exam->ends_at);
            [$questionOrder, $optionOrder] = $source ? [$source->question_order, $source->option_order] : $this->newOrder($exam);

            $attempt = $exam->attempts()->create([
                'student_id' => $student->id,
                'reschedule_id' => $slot?->id,
                'attempt_no' => 1 + (int) $exam->attempts()->where('student_id', $student->id)->max('attempt_no'),
                'kind' => $slot?->kind ?? 'utama',
                'active_key' => $exam->id.'-'.$student->id,
                'started_at' => $now,
                'deadline_at' => $deadline,
                'question_order' => $questionOrder,
                'option_order' => $optionOrder,
            ]);

            if ($source) {
                // Percobaan lama tetap utuh; jawabannya disalin sebagai titik lanjut.
                ExamAnswer::insert($source->answers->reject->isBlank()->map(fn ($a) => [
                    'exam_attempt_id' => $attempt->id, 'exam_question_id' => $a->exam_question_id,
                    'option_id' => $a->option_id, 'text' => $a->text, 'rev' => 1, 'saved_at' => $now,
                ])->values()->all());
            }
            $slot?->update(['used_at' => $now]);

            return $attempt;
        });
    }

    /** Urutan soal/pilihan dibuat sekali lalu disimpan, sehingga tetap sama setelah halaman dimuat ulang. */
    private function newOrder(Exam $exam): array
    {
        $questions = $exam->questions()->with('options')->get();
        $order = $questions->pluck('id');
        $options = $questions->mapWithKeys(function ($q) use ($exam) {
            $ids = $q->options->pluck('id');

            return [$q->id => ($exam->shuffle_options && $q->type === 'pilihan' ? $ids->shuffle() : $ids)->values()->all()];
        });

        return [($exam->shuffle_questions ? $order->shuffle() : $order)->values()->all(), $options->all()];
    }

    /** Data untuk layar ujian. Kunci, pembahasan, dan penanda "benar" tidak pernah ikut. */
    public function paper(ExamAttempt $attempt): array
    {
        $questions = ExamQuestion::with('options')->where('exam_id', $attempt->exam_id)->get()->keyBy('id');
        $answers = $attempt->answers()->get()->keyBy('exam_question_id');

        return collect($attempt->question_order)->filter(fn ($id) => $questions->has($id))->values()->map(function ($id) use ($questions, $answers, $attempt) {
            $q = $questions[$id];
            $options = $q->options->keyBy('id');
            $answer = $answers->get($id);

            return [
                'id' => $q->id,
                'type' => $q->type,
                'body' => $q->body,
                'points' => $q->points,
                'image' => $q->image_path ? route('student.attempts.image', [$attempt, $q->id], false) : null,
                'options' => collect($attempt->option_order[$id] ?? [])->map(fn ($oid) => ['id' => $oid, 'body' => $options[$oid]->body])->values()->all(),
                'answer' => ['option' => $answer?->option_id, 'text' => $answer?->text, 'rev' => $answer?->rev ?? 0],
            ];
        })->all();
    }

    /**
     * Menyimpan jawaban. Tiap jawaban membawa nomor urut (rev): kiriman ulang yang sama diterima diam-diam,
     * kiriman yang lebih lama dari yang tersimpan dikembalikan sebagai "stale" agar tidak menimpa jawaban baru.
     *
     * @return array{saved: array<int,int>, stale: array<int,array>}
     */
    public function save(ExamAttempt $attempt, array $answers): array
    {
        $result = DB::transaction(function () use ($attempt, $answers) {
            $locked = ExamAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isRunning()) {
                return 'already_finished';
            }
            if ($locked->isExpired()) {
                return 'time_over';
            }

            return $this->writeAnswers($locked, $answers);
        });

        if ($result === 'time_over') {
            $this->finalize($attempt, 'waktu_habis');
        }
        if (is_string($result)) {
            throw new RuleViolation($result, $result === 'time_over' ? 'Waktu ujian sudah habis. Jawaban terakhir yang tersimpan sudah dikumpulkan.' : 'Ujian ini sudah dikumpulkan dan tidak bisa diubah.', 409);
        }

        return $result;
    }

    private function writeAnswers(ExamAttempt $attempt, array $answers): array
    {
        $saved = $stale = $rows = [];
        $existing = $attempt->answers()->get()->keyBy('exam_question_id');
        $now = now();

        foreach ($answers as $a) {
            $qid = (int) $a['q'];
            if (! array_key_exists($qid, $attempt->option_order)) {
                throw new RuleViolation('unknown_question', 'Soal tidak termasuk dalam ujian ini.');
            }
            $allowed = $attempt->option_order[$qid];
            $option = isset($a['option']) ? (int) $a['option'] : null;
            if ($option !== null && ! in_array($option, $allowed, true)) {
                throw new RuleViolation('unknown_option', 'Pilihan jawaban tidak termasuk dalam soal ini.');
            }
            $text = $allowed === [] ? mb_substr((string) ($a['text'] ?? ''), 0, self::MAX_TEXT) : null;
            $rev = (int) $a['rev'];

            $old = $existing->get($qid);
            if ($old && $rev <= $old->rev) {
                $same = $old->option_id === $option && (string) $old->text === (string) $text;
                $same ? $saved[$qid] = $old->rev : $stale[$qid] = ['option' => $old->option_id, 'text' => $old->text, 'rev' => $old->rev];

                continue;
            }
            $rows[$qid] = ['exam_attempt_id' => $attempt->id, 'exam_question_id' => $qid, 'option_id' => $option, 'text' => $text, 'rev' => $rev, 'saved_at' => $now];
            $saved[$qid] = $rev;
        }

        if ($rows) {
            ExamAnswer::upsert(array_values($rows), ['exam_attempt_id', 'exam_question_id'], ['option_id', 'text', 'rev', 'saved_at']);
        }

        return ['saved' => $saved, 'stale' => $stale];
    }

    /** Aman dipanggil berulang: percobaan yang sudah selesai dikembalikan apa adanya. */
    public function submit(ExamAttempt $attempt, array $answers = []): ExamAttempt
    {
        try {
            if (! $attempt->fresh()->isRunning()) {
                return $attempt->fresh();
            }

            $outcome = DB::transaction(function () use ($attempt, $answers) {
                $locked = ExamAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
                if (! $locked->isRunning()) {
                    return 'done';
                }
                if ($locked->isExpired()) {
                    return 'late';
                }
                if ($answers) {
                    $this->writeAnswers($locked, $answers);
                }
                $this->finalize($locked, 'dikirim');

                return 'ok';
            });

            if ($outcome === 'late') {
                $this->finalize($attempt, 'waktu_habis');
            }
            if ($outcome !== 'done') {
                Metric::log('exam.submit', 'success', $outcome === 'late' ? 'auto_deadline' : null);
            }

            return $attempt->fresh();
        } catch (RuleViolation $e) {
            Metric::log('exam.submit', 'rejected', $e->reason);
            throw $e;
        } catch (Throwable $e) {
            Metric::log('exam.submit', 'error', class_basename($e));
            throw $e;
        }
    }

    /** Menutup percobaan dan menilai pilihan ganda dari jawaban terakhir yang tersimpan. */
    public function finalize(ExamAttempt $attempt, string $status): void
    {
        DB::transaction(function () use ($attempt, $status) {
            $attempt = ExamAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if (! $attempt->isRunning()) {
                return;
            }

            $questions = ExamQuestion::with('options')->where('exam_id', $attempt->exam_id)->get();
            $answers = $attempt->answers()->get()->keyBy('exam_question_id');
            $now = now();
            $rows = $questions->map(function ($q) use ($attempt, $answers, $now) {
                $a = $answers->get($q->id);
                $blank = ! $a || $a->isBlank();
                $key = $q->options->firstWhere('is_correct', true)?->id;
                $auto = $q->type === 'pilihan' || $blank; // esai kosong bernilai 0 tanpa menunggu guru

                return [
                    'exam_attempt_id' => $attempt->id, 'exam_question_id' => $q->id,
                    'option_id' => $a?->option_id, 'text' => $a?->text, 'rev' => $a?->rev ?? 0, 'saved_at' => $a?->saved_at,
                    'points' => $auto ? (! $blank && $q->type === 'pilihan' && $a->option_id === $key ? $q->points : 0) : null,
                    'graded_at' => $auto ? $now : null,
                ];
            });
            ExamAnswer::upsert($rows->all(), ['exam_attempt_id', 'exam_question_id'], ['points', 'graded_at']);

            $attempt->update([
                'status' => $status, 'active_key' => null,
                'finished_at' => $status === 'waktu_habis' ? $attempt->deadline_at : $now,
            ]);
            $this->recompute($attempt);
        });
    }

    /** Menutup percobaan yang melewati batas waktu meski perangkat siswa mati atau terputus. */
    public function finalizeExpired(?Exam $exam = null, ?Student $student = null): int
    {
        $ids = ExamAttempt::where('status', 'berjalan')->where('deadline_at', '<=', now())
            ->when($exam, fn ($q) => $q->where('exam_id', $exam->id))
            ->when($student, fn ($q) => $q->where('student_id', $student->id))
            ->pluck('id');

        foreach ($ids as $id) {
            $this->finalize(ExamAttempt::findOrFail($id), 'waktu_habis');
            Metric::log('exam.submit', 'success', 'auto_deadline');
        }

        return $ids->count();
    }

    // ---------------------------------------------------------------- Penilaian

    public function recompute(ExamAttempt $attempt): void
    {
        $total = (float) ExamQuestion::where('exam_id', $attempt->exam_id)->sum('points');
        $earned = (float) $attempt->answers()->sum('points');
        $graded = ! $attempt->answers()->whereNull('graded_at')->exists();

        $attempt->update([
            'points_total' => $total, 'points_earned' => $earned, 'is_graded' => $graded,
            'score' => $graded && $total > 0 ? round($earned / $total * 100, 2) : null, // belum final sebelum esai diperiksa
        ]);
    }

    /** @param array<int,array{points: mixed, feedback: ?string}> $grades kunci = id jawaban */
    public function gradeEssays(ExamAttempt $attempt, array $grades, User $user): void
    {
        if ($attempt->isRunning()) {
            throw new RuleViolation('attempt_running', 'Siswa masih mengerjakan ujian ini.', 409);
        }

        DB::transaction(function () use ($attempt, $grades, $user) {
            $answers = $attempt->answers()->with('question')->whereIn('id', array_keys($grades))->get();
            foreach ($answers as $answer) {
                $points = $grades[$answer->id]['points'] ?? null;
                if ($answer->question->type !== 'esai' || $points === null || $points === '') {
                    continue;
                }
                if ($points < 0 || $points > $answer->question->points) {
                    throw new RuleViolation('points_range', 'Poin untuk setiap esai harus antara 0 dan bobot soalnya.');
                }
                $before = $answer->graded_at ? $answer->points : null;
                $answer->update(['points' => $points, 'feedback' => $grades[$answer->id]['feedback'] ?? null, 'graded_by' => $user->id, 'graded_at' => now()]);
                if ($before !== null && (float) $before !== (float) $points) {
                    Audit::log('ujian.ubah_nilai', $attempt, "Mengubah poin esai {$attempt->student->user->name}", ['points' => [$before, (float) $points]]);
                }
            }
            $this->recompute($attempt);
        });
    }

    public function publishResults(Exam $exam): void
    {
        $this->finalizeExpired($exam);

        $ungraded = $exam->attempts()->where('status', '!=', 'berjalan')->where('is_graded', false)->count();
        $pending = $exam->reschedules()->whereNull('used_at')->where('ends_at', '>', now())->count();
        $problem = match (true) {
            now()->lt($exam->ends_at) => 'Hasil baru bisa diterbitkan setelah jadwal ujian berakhir.',
            $exam->attempts()->where('status', 'berjalan')->exists() => 'Masih ada siswa yang mengerjakan ujian ini.',
            $ungraded > 0 => "Esai dari {$ungraded} siswa belum diperiksa.",
            $pending > 0 => "Masih ada {$pending} jadwal susulan atau pemulihan yang belum dikerjakan.",
            default => null,
        };
        if ($problem) {
            throw new RuleViolation('results_not_ready', $problem, 409);
        }

        $exam->update(['results_published_at' => now()]);
        Audit::log('ujian.terbitkan_hasil', $exam, "Menerbitkan hasil {$exam->title}");
        Notifier::toStudents($exam->attempts()->pluck('student_id'), 'nilai', "Hasil ujian terbit: {$exam->title}", null, route('student.exams.show', $exam, false));
    }

    /** Percobaan yang dihitung untuk tiap siswa: percobaan selesai yang terakhir. */
    public function countedAttempts(Exam $exam): Collection
    {
        return $exam->attempts()->where('status', '!=', 'berjalan')->orderBy('attempt_no')->get()->keyBy('student_id');
    }

    // ---------------------------------------------------------------- Penjadwalan ulang

    public function reschedule(Exam $exam, Student $student, array $data, User $user): ExamReschedule
    {
        $this->finalizeExpired($exam, $student);
        if ($exam->results_published_at) {
            throw new RuleViolation('results_published', 'Hasil ujian sudah terbit. Tarik dulu hasilnya sebelum memberi susulan.', 409);
        }
        if (! $exam->isFor($student)) {
            throw new RuleViolation('not_assigned', 'Siswa ini bukan peserta ujian.');
        }

        $last = $exam->attempts()->where('student_id', $student->id)->latest('attempt_no')->first();
        if ($last?->isRunning()) {
            throw new RuleViolation('attempt_running', 'Siswa ini masih mengerjakan ujian.', 409);
        }
        if ($data['kind'] === 'pemulihan' && $last?->status !== 'waktu_habis') {
            throw new RuleViolation('nothing_to_recover', 'Pemulihan hanya untuk percobaan yang terhenti karena waktu habis. Pilih susulan.');
        }
        if ($exam->reschedules()->where('student_id', $student->id)->whereNull('used_at')->where('ends_at', '>', now())->exists()) {
            throw new RuleViolation('already_rescheduled', 'Siswa ini sudah punya jadwal ulang yang belum dipakai.', 409);
        }

        $slot = $exam->reschedules()->create([
            'student_id' => $student->id, 'kind' => $data['kind'],
            'source_attempt_id' => $data['kind'] === 'pemulihan' ? $last->id : null,
            'starts_at' => $data['starts_at'], 'ends_at' => $data['ends_at'],
            'duration_minutes' => $data['duration_minutes'], 'reason' => $data['reason'], 'approved_by' => $user->id,
        ]);
        Audit::log('ujian.jadwal_ulang', $slot, ucfirst($slot->kind)." {$exam->title} untuk {$student->user->name}", [], $data['reason']);
        Notifier::toStudents([$student->id], 'ujian', ucfirst($slot->kind).": {$exam->title}",
            'Dibuka '.$slot->starts_at->translatedFormat('l, j F').' pukul '.$slot->starts_at->format('H.i').'.', route('student.exams.show', $exam, false));

        return $slot;
    }
}
