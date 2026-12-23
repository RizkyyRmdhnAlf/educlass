<?php

use Carbon\CarbonInterface;
use Illuminate\Support\HtmlString;

if (! function_exists('tgl')) {
    /** "Sen, 5 Jan" atau "Sen, 5 Jan 2025" bila bukan tahun ini. */
    function tgl(?CarbonInterface $at): string
    {
        return $at ? $at->translatedFormat($at->isCurrentYear() ? 'D, j M' : 'D, j M Y') : '–';
    }

    function jam(?CarbonInterface $at): string
    {
        return $at ? $at->format('H.i') : '–';
    }

    function tgl_jam(?CarbonInterface $at): string
    {
        if (! $at) {
            return '–';
        }
        $day = match (true) {
            $at->isToday() => 'Hari ini', $at->isTomorrow() => 'Besok', $at->isYesterday() => 'Kemarin', default => tgl($at),
        };

        return $day.' pukul '.jam($at);
    }

    /** Nilai untuk <input type="datetime-local">. */
    function input_waktu(?CarbonInterface $at): ?string
    {
        return $at?->format('Y-m-d\TH:i');
    }

    /** 87.5 => "87,5"; 90.00 => "90" */
    function angka(float|int|string|null $n): string
    {
        return $n === null ? '–' : rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    }

    /** Teks pengguna menjadi paragraf aman: selalu di-escape, tautan http(s) dibuat bisa diklik. */
    function teks(?string $text): HtmlString
    {
        $safe = e(trim((string) $text));
        $safe = preg_replace('~https?://[^\s<]+[^\s<.,;:!?)]~u', '<a href="$0" target="_blank" rel="noopener noreferrer">$0</a>', $safe);

        return new HtmlString(nl2br($safe, false));
    }

    /** Alamat aset + penanda versi supaya cache browser selalu mengikuti berkas terbaru. */
    function aset(string $path): string
    {
        static $versions = [];
        $versions[$path] ??= @filemtime(public_path($path)) ?: 0;

        return asset($path).'?v='.base_convert((string) $versions[$path], 10, 36);
    }
}
