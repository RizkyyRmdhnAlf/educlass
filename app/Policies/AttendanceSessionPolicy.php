<?php

namespace App\Policies;

use App\Models\AttendanceSession;
use App\Models\User;

class AttendanceSessionPolicy
{
    public function manage(User $user, AttendanceSession $session): bool
    {
        return $user->can('manage', $session->course);
    }
}
