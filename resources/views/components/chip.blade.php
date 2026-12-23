@props(['state', 'label' => null])
@php
    [$color, $text] = [
        'draf' => ['', 'Draf'], 'terbit' => ['green', 'Terbit'], 'dijadwalkan' => ['blue', 'Dijadwalkan'], 'berlangsung' => ['ink', 'Berlangsung'], 'selesai' => ['', 'Selesai'],
        'hasil_terbit' => ['green', 'Hasil terbit'], 'hadir' => ['green', 'Hadir'], 'terlambat' => ['amber', 'Terlambat'], 'izin' => ['blue', 'Izin'], 'sakit' => ['purple', 'Sakit'], 'alpa' => ['red', 'Alpa'],
        'belum' => ['', 'Belum dikumpulkan'], 'dikumpulkan' => ['blue', 'Dikumpulkan'], 'dinilai' => ['green', 'Dinilai'], 'berjalan' => ['ink', 'Mengerjakan'], 'dikirim' => ['green', 'Dikirim'], 'waktu_habis' => ['amber', 'Waktu habis'],
        'aktif' => ['green', 'Aktif'], 'nonaktif' => ['red', 'Nonaktif'],
    ][$state] ?? ['', $state];
@endphp
<span {{ $attributes->class(['chip', $color]) }}>{{ $label ?? $text }}</span>
