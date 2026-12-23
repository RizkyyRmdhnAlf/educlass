<?php

namespace App\Policies;

use App\Models\ExamAttempt;
use App\Models\User;

class ExamAttemptPolicy
{
    /** Siswa hanya bisa membuka percobaannya sendiri. */
    public function own(User $user, ExamAttempt $attempt): bool
    {
        return $user->isStudent() && $user->student?->id === $attempt->student_id;
    }
}
