<?php

namespace App\Policies;

use App\Models\Material;
use App\Models\User;

class MaterialPolicy
{
    public function manage(User $user, Material $material): bool
    {
        return $user->can('manage', $material->course);
    }

    /** Draf tidak pernah terlihat oleh siswa. */
    public function view(User $user, Material $material): bool
    {
        return $material->isPublished() && $user->can('attend', $material->course);
    }
}
