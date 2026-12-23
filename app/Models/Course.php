<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Course extends Model
{
    protected $table = 'teaching_assignments';

    /** Ruang belajar: satu guru, satu mapel, satu kelas (tabel teaching_assignments). */
    public function classroom(): BelongsTo { return $this->belongsTo(Classroom::class, 'class_id'); }

    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }

    public function teacher(): BelongsTo { return $this->belongsTo(Teacher::class); }

    public function schedules(): HasMany { return $this->hasMany(ClassSchedule::class)->orderBy('weekday')->orderBy('starts'); }

    public function sessions(): HasMany { return $this->hasMany(AttendanceSession::class); }

    public function materials(): HasMany { return $this->hasMany(Material::class); }

    public function assignments(): HasMany { return $this->hasMany(Assignment::class); }

    public function announcements(): HasMany { return $this->hasMany(Announcement::class); }

    public function exams(): BelongsToMany { return $this->belongsToMany(Exam::class, 'exam_course'); }

    /** Siswa aktif di kelas ini, urut nama. */
    public function roster(): Collection
    {
        return Student::with('user')
            ->whereIn('id', Enrollment::where('class_id', $this->class_id)->whereNull('left_at')->select('student_id'))
            ->get()->sortBy('user.name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    public function hasStudent(Student $student): bool
    {
        return Enrollment::where('class_id', $this->class_id)->where('student_id', $student->id)->whereNull('left_at')->exists();
    }

    public function getLabelAttribute(): string
    {
        return $this->subject->name.' '.$this->classroom->name;
    }
}
