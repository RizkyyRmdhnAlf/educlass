<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    public const TYPES = ['pilihan' => 'Pilihan ganda', 'esai' => 'Esai'];

    protected $casts = ['points' => 'float', 'archived_at' => 'datetime'];

    public function options(): HasMany { return $this->hasMany(QuestionOption::class)->orderBy('position'); }

    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }

    public function teacher(): BelongsTo { return $this->belongsTo(Teacher::class); }
}
