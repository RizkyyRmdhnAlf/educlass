<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    protected $casts = ['left_at' => 'datetime'];

    public function classroom(): BelongsTo { return $this->belongsTo(Classroom::class, 'class_id'); }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}
