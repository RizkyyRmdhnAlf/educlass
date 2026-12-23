<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use App\Models\Assignment;
use App\Models\Student;
use App\Models\Submission;
use App\Models\SubmissionVersion;
use App\Support\Metric;
use App\Support\Uploads;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SubmissionService
{
    /**
     * Berkas dan catatan disimpan dalam satu transaksi: bila satu berkas gagal, tidak ada versi yang tercatat.
     * Kunci idempoten dari formulir membuat klik ganda / kirim ulang tetap menghasilkan satu versi.
     */
    public function submit(Assignment $assignment, Student $student, ?string $text, array $files, string $key): SubmissionVersion
    {
        try {
            $version = $this->store($assignment, $student, $text, $files, $key);
            Metric::log('assignment.submit', 'success');

            return $version;
        } catch (RuleViolation $e) {
            Metric::log('assignment.submit', 'rejected', $e->reason);
            throw $e;
        } catch (Throwable $e) {
            Metric::log('assignment.submit', 'error', class_basename($e));
            throw $e;
        }
    }

    private function store(Assignment $assignment, Student $student, ?string $text, array $files, string $key): SubmissionVersion
    {
        $now = now();
        $late = $assignment->due_at !== null && $now->gt($assignment->due_at);
        $stored = [];

        Submission::insertOrIgnore(['assignment_id' => $assignment->id, 'student_id' => $student->id, 'created_at' => $now, 'updated_at' => $now]);

        try {
            return DB::transaction(function () use ($assignment, $student, $text, $files, $key, $now, $late, &$stored) {
                $submission = Submission::where('assignment_id', $assignment->id)->where('student_id', $student->id)->lockForUpdate()->firstOrFail();

                if ($same = $submission->versions()->where('idempotency_key', $key)->first()) {
                    return $same;
                }
                if ($late && ! $assignment->allow_late) {
                    throw new RuleViolation('past_due', 'Tenggat tugas sudah lewat dan guru tidak menerima pengumpulan terlambat.');
                }
                if ($submission->latest_version > 0 && ! $assignment->allow_resubmit) {
                    throw new RuleViolation('resubmit_disabled', 'Tugas ini hanya bisa dikumpulkan satu kali.');
                }

                $version = $submission->versions()->create([
                    'version' => $submission->latest_version + 1, 'text' => $text, 'is_late' => $late,
                    'receipt' => 'EC-'.$now->format('ymd').'-'.strtoupper(Str::random(6)),
                    'idempotency_key' => $key, 'submitted_at' => $now,
                ]);
                foreach ($files as $file) {
                    $stored[] = Uploads::attach($version, $file, $student->user_id)->path;
                }

                $submission->update(['latest_version' => $version->version, 'submitted_at' => $now, 'is_late' => $late]);

                return $version;
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($stored);
            throw $e;
        }
    }
}
