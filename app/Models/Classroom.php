<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classroom extends Model
{
    protected $table = 'classes';

    public function term(): BelongsTo { return $this->belongsTo(AcademicTerm::class, 'academic_term_id'); }

    public function homeroomTeacher(): BelongsTo { return $this->belongsTo(Teacher::class, 'homeroom_teacher_id'); }

    public function enrollments(): HasMany { return $this->hasMany(Enrollment::class, 'class_id'); }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'enrollments', 'class_id', 'student_id')->wherePivotNull('left_at')->withTimestamps();
    }

    public function courses(): HasMany { return $this->hasMany(Course::class, 'class_id'); }
}
