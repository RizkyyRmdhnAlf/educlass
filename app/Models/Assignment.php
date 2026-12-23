<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Assignment extends Model
{
    protected $casts = ['due_at' => 'datetime', 'published_at' => 'datetime', 'allow_resubmit' => 'boolean', 'allow_late' => 'boolean'];

    public function course(): BelongsTo { return $this->belongsTo(Course::class); }

    public function attachments(): MorphMany { return $this->morphMany(Attachment::class, 'attachable'); }

    public function submissions(): HasMany { return $this->hasMany(Submission::class); }

    public function isPastDue(): bool
    {
        return $this->due_at !== null && now()->gt($this->due_at);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }
}
