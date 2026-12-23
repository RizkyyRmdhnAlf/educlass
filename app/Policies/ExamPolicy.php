<?php

namespace App\Policies;

use App\Models\Exam;
use App\Models\User;

class ExamPolicy
{
    public function manage(User $user, Exam $exam): bool
    {
        return $user->isTeacher() && $user->teacher?->id === $exam->teacher_id;
    }

    public function take(User $user, Exam $exam): bool
    {
        return $user->isStudent() && $user->student && $exam->published_at !== null
            && ($exam->isFor($user->student) || $exam->attempts()->where('student_id', $user->student->id)->exists());
    }

    /** Isi jawaban: guru pemilik ujian, atau admin dengan wewenang khusus yang masih berlaku. */
    public function readAnswers(User $user, Exam $exam): bool
    {
        return $this->manage($user, $exam)
            || ($user->isAdmin() && $exam->grants()->where('user_id', $user->id)->where('expires_at', '>', now())->exists());
    }
}
