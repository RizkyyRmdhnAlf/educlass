<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAnswer extends Model
{
    public $timestamps = false;

    protected $casts = ['saved_at' => 'datetime', 'graded_at' => 'datetime', 'points' => 'float'];

    public function attempt(): BelongsTo { return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id'); }

    public function question(): BelongsTo { return $this->belongsTo(ExamQuestion::class, 'exam_question_id'); }

    public function isBlank(): bool { return $this->option_id === null && trim((string) $this->text) === ''; }
}
