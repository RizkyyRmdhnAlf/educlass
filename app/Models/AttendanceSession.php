<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceSession extends Model
{
    protected $hidden = ['secret'];

    protected $casts = ['starts_at' => 'datetime', 'late_at' => 'datetime', 'ends_at' => 'datetime', 'closed_at' => 'datetime'];

    public function course(): BelongsTo { return $this->belongsTo(Course::class); }

    public function records(): HasMany { return $this->hasMany(AttendanceRecord::class, 'session_id'); }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereNull('closed_at')->where('starts_at', '<=', now())->where('ends_at', '>', now());
    }

    public function isOpen(): bool
    {
        return $this->state() === 'berlangsung';
    }

    /** dijadwalkan | berlangsung | selesai, selalu dihitung dari waktu server. */
    public function state(): string
    {
        return match (true) {
            $this->closed_at !== null || now()->gte($this->ends_at) => 'selesai',
            now()->lt($this->starts_at) => 'dijadwalkan',
            default => 'berlangsung',
        };
    }
}
