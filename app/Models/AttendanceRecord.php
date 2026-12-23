<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    public const STATUSES = ['hadir' => 'Hadir', 'terlambat' => 'Terlambat', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa'];

    public const LETTERS = ['hadir' => 'H', 'terlambat' => 'T', 'izin' => 'I', 'sakit' => 'S', 'alpa' => 'A'];

    protected $casts = ['checked_in_at' => 'datetime', 'is_corrected' => 'boolean'];

    public function session(): BelongsTo { return $this->belongsTo(AttendanceSession::class, 'session_id'); }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}
