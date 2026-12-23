<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\ExamService;
use App\Support\Csv;
use App\Support\Recap;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RecapController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['ruang' => ['nullable', 'integer'], 'dari' => ['nullable', 'date'], 'sampai' => ['nullable', 'date', 'after_or_equal:dari']]);
        $courses = $this->teacher()->courses()->with('subject', 'classroom.term')->get()
            ->sortBy(fn ($c) => ($c->classroom->term->is_active ? '0' : '1').$c->classroom->name.$c->subject->name, SORT_NATURAL)->values();
        $course = isset($data['ruang']) ? $courses->firstWhere('id', $data['ruang']) ?? abort(403) : $courses->first();
        $from = isset($data['dari']) ? Carbon::parse($data['dari'])->startOfDay() : $course?->classroom->term->starts_on->startOfDay();
        $to = isset($data['sampai']) ? Carbon::parse($data['sampai'])->endOfDay() : $course?->classroom->term->ends_on->endOfDay();

        $recap = $course ? Recap::course($course, $from, $to, app(ExamService::class)) : null;

        if ($course && $request->query('unduh') === 'csv') {
            return $this->csv($course, $recap);
        }

        return view('teacher.recap', ['courses' => $courses, 'course' => $course, 'from' => $from, 'to' => $to, 'recap' => $recap]);
    }

    private function csv(Course $course, array $recap)
    {
        $header = array_merge(['NIS', 'Nama', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa', 'Belum tercatat', 'Kehadiran (%)'],
            $recap['assignments']->map(fn ($a) => "Tugas: {$a->title} (bobot {$a->weight})")->all(), ['Rata-rata tugas'],
            $recap['exams']->map(fn ($e) => "Ujian: {$e->title}")->all());

        return Csv::download(Str::slug('rekap '.$course->label).'.csv', $header, $recap['rows']->map(fn ($r) => array_merge(
            [$r['student']->nis, $r['student']->user->name, $r['count']['hadir'], $r['count']['terlambat'], $r['count']['izin'], $r['count']['sakit'], $r['count']['alpa'], $r['missing'], $r['rate']],
            $recap['assignments']->map(fn ($a) => $r['scores'][$a->id] ?? '')->all(), [$r['average']],
            $recap['exams']->map(fn ($e) => $r['exams'][$e->id] ?? '')->all())));
    }
}
