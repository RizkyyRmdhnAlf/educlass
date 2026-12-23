<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\Assignment;
use App\Models\Material;
use App\Models\SubmissionVersion;
use App\Models\User;

class AttachmentPolicy
{
    /** Hak unduh mengikuti induknya: materi, tugas, atau jawaban siswa. */
    public function download(User $user, Attachment $attachment): bool
    {
        $owner = $attachment->attachable;

        return match (true) {
            $owner instanceof Material, $owner instanceof Assignment => $user->can('manage', $owner) || $user->can('view', $owner),
            $owner instanceof SubmissionVersion => $user->can('view', $owner->submission),
            default => false,
        };
    }
}
