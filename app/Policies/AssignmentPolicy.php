<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\User;

class AssignmentPolicy
{
    public function manage(User $user, Assignment $assignment): bool
    {
        return $user->can('manage', $assignment->course);
    }

    /** Draf tidak pernah terlihat oleh siswa. */
    public function view(User $user, Assignment $assignment): bool
    {
        return $assignment->isPublished() && $user->can('attend', $assignment->course);
    }
}
