<?php

namespace App\Support;

use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Services\ExamService;
use Carbon\CarbonInterface;

class Recap
{
    /** Kehadiran, nilai tugas, dan nilai ujian per siswa untuk satu ruang belajar dalam satu periode. */
    public static function course(Course $course, CarbonInterface $from, CarbonInterface $to, ExamService $exams): array
    {
        $sessions = $course->sessions()->with('records')->whereBetween('starts_at', [$from, $to])->where('starts_at', '<=', now())->orderBy('starts_at')->get();
        $assignments = $course->assignments()->published()->with('submissions')->whereBetween('published_at', [$from, $to])->orderBy('published_at')->get();
        $examList = $course->exams()->whereNotNull('published_at')->whereBetween('starts_at', [$from, $to])->where('starts_at', '<=', now())->orderBy('starts_at')->get();
        $results = $examList->mapWithKeys(fn ($e) => [$e->id => $exams->countedAttempts($e)]);
        $marks = $sessions->mapWithKeys(fn ($s) => [$s->id => $s->records->keyBy('student_id')]);

        $rows = $course->roster()->map(function ($student) use ($sessions, $marks, $assignments, $examList, $results) {
            $line = $sessions->mapWithKeys(fn ($s) => [$s->id => $marks[$s->id]->get($student->id)?->status]);
            $count = array_merge(array_fill_keys(array_keys(AttendanceRecord::STATUSES), 0), $line->filter()->countBy()->all());
            $recorded = array_sum($count);

            $scores = $weighted = $weights = [];
            foreach ($assignments as $a) {
                $sub = $a->submissions->firstWhere('student_id', $student->id);
                if ($sub?->isGraded()) {
                    $scores[$a->id] = $sub->score;
                    $weighted[] = $sub->score * $a->weight;
                    $weights[] = $a->weight;
                }
            }

            return [
                'student' => $student, 'marks' => $line, 'count' => $count, 'missing' => $sessions->count() - $recorded,
                'rate' => $recorded > 0 ? round(($count['hadir'] + $count['terlambat']) / $recorded * 100) : null,
                'scores' => $scores, 'average' => $weights ? round(array_sum($weighted) / array_sum($weights), 1) : null,
                'exams' => $examList->mapWithKeys(fn ($e) => [$e->id => $results[$e->id]->get($student->id)?->score])->filter(fn ($v) => $v !== null)->all(),
            ];
        });

        return ['sessions' => $sessions, 'assignments' => $assignments, 'exams' => $examList, 'rows' => $rows];
    }
}
