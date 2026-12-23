<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function courses(): HasMany { return $this->hasMany(Course::class); }

    public function exams(): HasMany { return $this->hasMany(Exam::class); }

    public function questions(): HasMany { return $this->hasMany(Question::class); }
}
