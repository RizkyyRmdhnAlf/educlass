<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Exam extends Model
{
    protected $casts = [
        'starts_at' => 'datetime', 'ends_at' => 'datetime', 'published_at' => 'datetime', 'results_published_at' => 'datetime',
        'shuffle_questions' => 'boolean', 'shuffle_options' => 'boolean', 'show_review' => 'boolean',
    ];

    public function teacher(): BelongsTo { return $this->belongsTo(Teacher::class); }

    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }

    public function period(): BelongsTo { return $this->belongsTo(ExamPeriod::class, 'exam_period_id'); }

    public function courses(): BelongsToMany { return $this->belongsToMany(Course::class, 'exam_course'); }

    public function questions(): HasMany { return $this->hasMany(ExamQuestion::class)->orderBy('position'); }

    public function attempts(): HasMany { return $this->hasMany(ExamAttempt::class); }

    public function reschedules(): HasMany { return $this->hasMany(ExamReschedule::class); }

    public function grants(): HasMany { return $this->hasMany(ExamAccessGrant::class); }

    /** draf | dijadwalkan | berlangsung | selesai | hasil_terbit */
    public function state(): string
    {
        return match (true) {
            $this->published_at === null => 'draf',
            $this->results_published_at !== null => 'hasil_terbit',
            now()->lt($this->starts_at) => 'dijadwalkan',
            now()->lt($this->ends_at) => 'berlangsung',
            default => 'selesai',
        };
    }

    /** Soal terkunci begitu jadwal dimulai atau ada percobaan. */
    public function isLocked(): bool
    {
        return ($this->published_at !== null && now()->gte($this->starts_at)) || $this->attempts()->exists();
    }

    public function studentIds(): Collection
    {
        return Enrollment::whereNull('left_at')
            ->whereIn('class_id', Course::whereIn('id', DB::table('exam_course')->where('exam_id', $this->id)->select('course_id'))->select('class_id'))
            ->distinct()->pluck('student_id');
    }

    public function isFor(Student $student): bool
    {
        return Enrollment::whereNull('left_at')->where('student_id', $student->id)
            ->whereIn('class_id', Course::whereIn('id', DB::table('exam_course')->where('exam_id', $this->id)->select('course_id'))->select('class_id'))
            ->exists();
    }

    public function scopeForStudent(Builder $q, Student $student): Builder
    {
        return $q->whereNotNull('published_at')->whereHas('courses', fn ($c) => $c->whereIn(
            'class_id', Enrollment::where('student_id', $student->id)->whereNull('left_at')->select('class_id')
        ));
    }
}
