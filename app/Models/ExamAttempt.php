<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamAttempt extends Model
{
    public const KINDS = ['utama' => 'Utama', 'susulan' => 'Susulan', 'pemulihan' => 'Pemulihan'];

    protected $casts = [
        'started_at' => 'datetime', 'deadline_at' => 'datetime', 'finished_at' => 'datetime',
        'question_order' => 'array', 'option_order' => 'array', 'is_graded' => 'boolean',
        'points_earned' => 'float', 'points_total' => 'float', 'score' => 'float',
    ];

    public function exam(): BelongsTo { return $this->belongsTo(Exam::class); }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }

    public function answers(): HasMany { return $this->hasMany(ExamAnswer::class); }

    public function isRunning(): bool { return $this->status === 'berjalan'; }

    public function isExpired(): bool { return now()->gte($this->deadline_at); }
}
