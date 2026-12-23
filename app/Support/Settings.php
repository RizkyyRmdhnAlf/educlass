<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Kebijakan sekolah: nilai bawaan di config/educlass.php, ditimpa tabel settings. */
class Settings
{
    public static function all(): array
    {
        $saved = Cache::remember('educlass.settings', 3600, fn () => DB::table('settings')->pluck('value', 'key')->all());

        return array_merge(config('educlass.defaults'), array_intersect_key($saved, config('educlass.defaults')));
    }

    public static function get(string $key): mixed
    {
        return static::all()[$key] ?? null;
    }

    public static function int(string $key): int
    {
        return (int) static::get($key);
    }

    public static function put(array $values): void
    {
        foreach (array_intersect_key($values, config('educlass.defaults')) as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => (string) $value, 'updated_at' => now()]);
        }
        Cache::forget('educlass.settings');
    }
}
