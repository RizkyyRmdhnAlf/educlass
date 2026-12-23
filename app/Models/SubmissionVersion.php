<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class SubmissionVersion extends Model
{
    protected $casts = ['submitted_at' => 'datetime', 'is_late' => 'boolean'];

    public function submission(): BelongsTo { return $this->belongsTo(Submission::class); }

    public function attachments(): MorphMany { return $this->morphMany(Attachment::class, 'attachable'); }
}
