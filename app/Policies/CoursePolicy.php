<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    /** Guru pengampu ruang belajar ini. */
    public function manage(User $user, Course $course): bool
    {
        return $user->isTeacher() && $user->teacher?->id === $course->teacher_id;
    }

    /** Siswa yang masih terdaftar di kelasnya. */
    public function attend(User $user, Course $course): bool
    {
        return $user->isStudent() && $user->student && $course->hasStudent($user->student);
    }
}
