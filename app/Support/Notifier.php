<?php

namespace App\Support;

use App\Models\AppNotification;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Support\Collection;

class Notifier
{
    /** @param iterable<int> $userIds */
    public static function send(iterable $userIds, string $type, string $title, ?string $body = null, ?string $url = null): void
    {
        $rows = collect($userIds)->unique()->map(fn ($id) => [
            'user_id' => $id, 'type' => $type, 'title' => mb_substr($title, 0, 255),
            'body' => $body ? mb_substr($body, 0, 500) : null, 'url' => $url, 'created_at' => now(),
        ]);

        $rows->chunk(500)->each(fn ($chunk) => AppNotification::insert($chunk->values()->all()));
    }

    public static function toClasses(array|Collection $classIds, string $type, string $title, ?string $body = null, ?string $url = null): void
    {
        $students = Enrollment::whereIn('class_id', $classIds)->whereNull('left_at')->select('student_id');
        static::send(Student::whereIn('id', $students)->pluck('user_id'), $type, $title, $body, $url);
    }

    public static function toStudents(iterable $studentIds, string $type, string $title, ?string $body = null, ?string $url = null): void
    {
        static::send(Student::whereIn('id', $studentIds)->pluck('user_id'), $type, $title, $body, $url);
    }
}
