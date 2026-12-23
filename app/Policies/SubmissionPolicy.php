<?php

namespace App\Policies;

use App\Models\Submission;
use App\Models\User;

class SubmissionPolicy
{
    public function grade(User $user, Submission $submission): bool
    {
        return $user->can('manage', $submission->assignment->course);
    }

    /** Hanya pemilik jawaban dan guru pengampu. */
    public function view(User $user, Submission $submission): bool
    {
        return ($user->isStudent() && $user->student?->id === $submission->student_id) || $this->grade($user, $submission);
    }
}
