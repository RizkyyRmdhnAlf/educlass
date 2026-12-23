<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class Audit
{
    /** Kolom yang tidak boleh pernah masuk jejak audit. */
    private const SECRET = ['password', 'remember_token', 'secret', 'code', 'token', 'is_correct'];

    public static function log(string $action, ?Model $subject, string $summary, array $changes = [], ?string $reason = null): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'actor_name' => auth()->user()?->name ?? 'Sistem',
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'summary' => mb_substr($summary, 0, 500),
            'changes' => array_diff_key($changes, array_flip(self::SECRET)) ?: null,
            'reason' => $reason,
            'ip' => request()?->ip(),
        ]);
    }
}
