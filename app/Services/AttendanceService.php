<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use App\Support\Audit;
use App\Support\Metric;
use App\Support\Notifier;
use App\Support\Settings;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AttendanceService
{
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // tanpa I, L, O, 0, 1

    public function open(Course $course, User $teacher, ?string $title, CarbonInterface $starts, int $lateMinutes, int $durationMinutes): AttendanceSession
    {
        $ends = $starts->copy()->addMinutes($durationMinutes);

        $clash = $course->sessions()->whereNull('closed_at')->where('starts_at', '<', $ends)->where('ends_at', '>', $starts)->where('ends_at', '>', now())->exists();
        if ($clash) {
            throw new RuleViolation('session_overlap', 'Kelas ini masih punya sesi absensi pada waktu tersebut. Akhiri sesi itu dulu atau pilih waktu lain.');
        }

        $session = $course->sessions()->create([
            'opened_by' => $teacher->id,
            'title' => $title,
            'starts_at' => $starts,
            'late_at' => $starts->copy()->addMinutes(min($lateMinutes, $durationMinutes)),
            'ends_at' => $ends,
            'code' => $this->newCode(),
            'secret' => Str::random(48),
        ]);

        Audit::log('absensi.buka', $session, "Membuka sesi absensi {$course->label}");
        Notifier::toClasses([$course->class_id], 'absensi', "Absensi {$course->subject->name}", 'Hadir sebelum '.$session->late_at->format('H.i').', ditutup '.$session->ends_at->format('H.i').'.', route('student.attendance', [], false));

        return $session;
    }

    public function newCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (AttendanceSession::where('code', $code)->where('ends_at', '>', now())->whereNull('closed_at')->exists());

        return $code;
    }

    /*
     | Token QR: {id sesi}.{langkah waktu}.{tanda tangan}. Tidak memuat identitas siswa, guru, atau kelas,
     | dan hanya sah untuk langkah waktu sekarang serta satu langkah sebelumnya (toleransi saat QR berganti).
     */
    public function token(AttendanceSession $session, ?int $step = null): string
    {
        $step ??= $this->step();
        $payload = base_convert((string) $session->id, 10, 36).'.'.$step;

        return $payload.'.'.$this->sign($session, $payload);
    }

    public function step(): int
    {
        return intdiv(now()->getTimestamp(), max(5, Settings::int('attendance_qr_seconds')));
    }

    /** Detik tersisa sampai QR berganti. */
    public function secondsLeft(): int
    {
        $every = max(5, Settings::int('attendance_qr_seconds'));

        return $every - now()->getTimestamp() % $every;
    }

    private function sign(AttendanceSession $session, string $payload): string
    {
        return substr(strtr(base64_encode(hash_hmac('sha256', $payload, $session->secret, true)), '+/', '-_'), 0, 22);
    }

    private function sessionFromToken(string $token): AttendanceSession
    {
        if (! preg_match('/^([0-9a-z]{1,12})\.(\d{1,12})\.([\w-]{22})$/', $token, $m)) {
            throw new RuleViolation('token_invalid', 'QR ini bukan QR absensi EduClass. Pindai QR yang ditampilkan gurumu.');
        }

        $session = AttendanceSession::find((int) base_convert($m[1], 36, 10));
        if (! $session || ! hash_equals($this->sign($session, "$m[1].$m[2]"), $m[3])) {
            throw new RuleViolation('token_invalid', 'QR tidak dikenali. Pindai ulang QR yang ditampilkan gurumu.');
        }

        $age = $this->step() - (int) $m[2];
        if ($age < 0 || $age > 1) {
            throw new RuleViolation('token_expired', 'QR ini sudah berganti. Pindai QR yang sedang tampil sekarang.');
        }

        return $session;
    }

    /** Siswa mencatat kehadiran sendiri. Panggilan berulang mengembalikan catatan yang sama. */
    public function checkIn(Student $student, ?string $token, ?string $code): array
    {
        try {
            $result = $this->attemptCheckIn($student, $token, $code);
            Metric::log('attendance.checkin', 'success', $result['duplicate'] ? 'duplicate' : null);

            return $result;
        } catch (RuleViolation $e) {
            Metric::log('attendance.checkin', 'rejected', $e->reason);
            throw $e;
        }
    }

    private function attemptCheckIn(Student $student, ?string $token, ?string $code): array
    {
        $key = 'absen-kode:'.$student->id;
        $max = max(1, Settings::int('attendance_code_attempts'));

        if ($token) {
            $session = $this->sessionFromToken($token);
        } else {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
                throw new RuleViolation('too_many_attempts', "Terlalu banyak kode salah. Coba lagi dalam {$minutes} menit, atau minta gurumu mencatat manual.", 429);
            }

            $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
            $candidates = AttendanceSession::where('code', $code)->latest('id')->limit(5)->get();
            $session = $candidates->first(fn ($s) => $s->isOpen()) ?? $candidates->first();

            if (! $session || $code === '') {
                RateLimiter::hit($key, Settings::int('attendance_code_lock_minutes') * 60);
                $left = RateLimiter::remaining($key, $max);
                throw new RuleViolation('code_invalid', 'Kode salah. Periksa lagi kode di layar gurumu'.($left > 0 ? " (sisa {$left} percobaan)." : '.'));
            }
        }

        if (! $session->course->hasStudent($student)) {
            if (! $token) {
                RateLimiter::hit($key, Settings::int('attendance_code_lock_minutes') * 60);
            }
            throw new RuleViolation('not_enrolled', 'Kamu tidak terdaftar di kelas untuk sesi absensi ini.', 403);
        }

        $existing = $session->records()->where('student_id', $student->id)->first();
        if ($existing) {
            return ['record' => $existing, 'session' => $session, 'duplicate' => true];
        }

        match ($session->state()) {
            'dijadwalkan' => throw new RuleViolation('session_not_started', 'Sesi absensi belum dimulai. Buka mulai pukul '.$session->starts_at->format('H.i').'.'),
            'selesai' => throw new RuleViolation('session_closed', 'Sesi absensi sudah ditutup. Temui gurumu jika kamu hadir di kelas.'),
            default => null,
        };

        $now = now();
        $inserted = AttendanceRecord::insertOrIgnore([
            'session_id' => $session->id, 'student_id' => $student->id,
            'status' => $now->gt($session->late_at) ? 'terlambat' : 'hadir',
            'method' => $token ? 'qr' : 'kode',
            'checked_in_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);
        RateLimiter::clear($key);

        return [
            'record' => $session->records()->where('student_id', $student->id)->firstOrFail(),
            'session' => $session,
            'duplicate' => $inserted === 0,
        ];
    }

    /** Koreksi atau pencatatan manual oleh guru; selalu beralasan dan tercatat. */
    public function setManual(AttendanceSession $session, Student $student, string $status, string $reason): AttendanceRecord
    {
        return DB::transaction(function () use ($session, $student, $status, $reason) {
            $record = $session->records()->where('student_id', $student->id)->lockForUpdate()->first();
            $before = $record?->status;

            if ($record) {
                $record->update(['status' => $status, 'note' => $reason, 'is_corrected' => $record->is_corrected || $before !== $status]);
            } else {
                $record = $session->records()->create([
                    'student_id' => $student->id, 'status' => $status, 'method' => 'manual', 'note' => $reason,
                    'checked_in_at' => in_array($status, ['hadir', 'terlambat'], true) ? now() : null,
                ]);
            }

            Audit::log('absensi.koreksi', $record, "{$student->user->name}: ".(AttendanceRecord::STATUSES[$before] ?? 'Belum tercatat').' menjadi '.AttendanceRecord::STATUSES[$status], ['status' => [$before, $status]], $reason);

            return $record;
        });
    }

    /** Semua siswa yang belum tercatat ditandai alpa setelah guru memverifikasi. */
    public function markRestAbsent(AttendanceSession $session): int
    {
        if ($session->isOpen()) {
            throw new RuleViolation('session_open', 'Akhiri sesi dulu sebelum menandai siswa yang belum hadir.');
        }

        $rest = $session->course->roster()->pluck('id')->diff($session->records()->pluck('student_id'));
        $now = now();
        $count = AttendanceRecord::insertOrIgnore($rest->map(fn ($id) => [
            'session_id' => $session->id, 'student_id' => $id, 'status' => 'alpa', 'method' => 'manual',
            'note' => 'Tidak tercatat hadir sampai sesi berakhir', 'created_at' => $now, 'updated_at' => $now,
        ])->values()->all());

        Audit::log('absensi.alpa_massal', $session, "Menandai {$count} siswa alpa di {$session->course->label}");

        return $count;
    }

    public function close(AttendanceSession $session): void
    {
        if ($session->state() !== 'selesai') {
            $session->update(['closed_at' => now()]);
            Audit::log('absensi.tutup', $session, "Mengakhiri sesi absensi {$session->course->label}");
        }
    }
}
