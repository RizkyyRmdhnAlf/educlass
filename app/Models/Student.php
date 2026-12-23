<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function enrollments(): HasMany { return $this->hasMany(Enrollment::class); }

    /** Rombel yang masih diikuti siswa. */
    public function classrooms(): BelongsToMany
    {
        return $this->belongsToMany(Classroom::class, 'enrollments', 'student_id', 'class_id')->wherePivotNull('left_at');
    }

    public function attendanceRecords(): HasMany { return $this->hasMany(AttendanceRecord::class); }

    public function submissions(): HasMany { return $this->hasMany(Submission::class); }

    public function attempts(): HasMany { return $this->hasMany(ExamAttempt::class); }

    /** Query ruang belajar yang boleh diakses siswa ini. */
    public function courses(): Builder
    {
        return Course::query()->whereIn('class_id', $this->enrollments()->whereNull('left_at')->select('class_id'));
    }

    public function currentClassroom(): ?Classroom
    {
        return $this->classrooms()->whereHas('term', fn ($q) => $q->where('is_active', true))->first();
    }
}
