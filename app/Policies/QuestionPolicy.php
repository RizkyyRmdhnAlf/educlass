<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\User;

class QuestionPolicy
{
    public function manage(User $user, Question $question): bool
    {
        return $user->isTeacher() && $user->teacher?->id === $question->teacher_id;
    }
}
