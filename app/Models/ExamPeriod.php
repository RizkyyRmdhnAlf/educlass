<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamPeriod extends Model
{
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function term(): BelongsTo { return $this->belongsTo(AcademicTerm::class, 'academic_term_id'); }

    public function exams(): HasMany { return $this->hasMany(Exam::class); }
}
