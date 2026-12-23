<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Submission extends Model
{
    protected $casts = ['submitted_at' => 'datetime', 'graded_at' => 'datetime', 'grade_published_at' => 'datetime', 'is_late' => 'boolean', 'score' => 'float'];

    public function assignment(): BelongsTo { return $this->belongsTo(Assignment::class); }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }

    public function versions(): HasMany { return $this->hasMany(SubmissionVersion::class)->orderByDesc('version'); }

    public function isGraded(): bool { return $this->graded_at !== null; }

    /** Nilai dinyatakan usang bila siswa mengumpulkan versi baru setelah dinilai. */
    public function gradeIsStale(): bool { return $this->isGraded() && $this->graded_version < $this->latest_version; }

    public function isGradePublished(): bool { return $this->isGraded() && $this->grade_published_at !== null; }

    /**
     * Status bagi siswa: "dinilai" baru muncul setelah nilai diterbitkan,
     * supaya guru bisa menilai bertahap tanpa terlihat.
     */
    public function statusFor(bool $forStudent): string
    {
        $graded = $forStudent ? $this->isGradePublished() : ($this->isGraded() && ! $this->gradeIsStale());

        return match (true) {
            $this->latest_version === 0 => 'belum',
            $graded => 'dinilai',
            $this->is_late => 'terlambat',
            default => 'dikumpulkan',
        };
    }
}
