<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamReschedule extends Model
{
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'used_at' => 'datetime'];

    public function exam(): BelongsTo { return $this->belongsTo(Exam::class); }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }

    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
}
