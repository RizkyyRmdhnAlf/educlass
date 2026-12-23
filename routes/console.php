<?php

use App\Services\ExamService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('educlass:tutup-ujian', function (ExamService $exams) {
    $this->info($exams->finalizeExpired().' percobaan ditutup karena waktunya habis.');
})->purpose('Menutup percobaan ujian yang melewati batas waktu');

Schedule::command('educlass:tutup-ujian')->everyMinute()->withoutOverlapping();
Schedule::command('educlass:cadangkan')->dailyAt('01:30');
Schedule::call(function () {
    DB::table('notifications')->whereNotNull('read_at')->where('created_at', '<', now()->subDays(120))->delete();
    DB::table('metric_events')->where('created_at', '<', now()->subDays(180))->delete();
})->name('educlass:bersih')->weekly();
