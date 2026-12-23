<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;

class AnnouncementPolicy
{
    public function manage(User $user, Announcement $announcement): bool
    {
        return $user->can('manage', $announcement->course);
    }

    /** Draf tidak pernah terlihat oleh siswa. */
    public function view(User $user, Announcement $announcement): bool
    {
        return $announcement->isPublished() && $user->can('attend', $announcement->course);
    }
}
