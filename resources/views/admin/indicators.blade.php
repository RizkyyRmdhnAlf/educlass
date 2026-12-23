@php
$rows = [
    ['Sesi absensi selesai tanpa koreksi manual', $sessionRate, 95, "$sessionClean dari $sessionTotal sesi. Izin, sakit, dan alpa yang ditetapkan guru tidak dihitung sebagai koreksi."],
    ['Keberhasilan pengumpulan tugas', $submit['rate'], 98, "{$submit['ok']} berhasil, {$submit['error']} gagal di sistem, {$submit['rejected']} ditolak sesuai aturan."],
    ['Keberhasilan kirim ujian', $exam['rate'], 99, "{$exam['ok']} berhasil ($autoDeadline ditutup otomatis saat waktu habis), {$exam['error']} gagal di sistem."],
];
$reasonText = ['token_expired' => 'QR sudah berganti', 'token_invalid' => 'QR tidak dikenali', 'code_invalid' => 'Kode salah', 'too_many_attempts' => 'Terlalu banyak kode salah', 'not_enrolled' => 'Bukan anggota kelas', 'session_closed' => 'Sesi sudah ditutup', 'session_not_started' => 'Sesi belum dimulai', 'past_due' => 'Lewat tenggat', 'resubmit_disabled' => 'Tidak boleh kirim ulang', 'already_finished' => 'Ujian sudah dikirim', 'time_over' => 'Waktu ujian habis'];
$areaText = ['attendance.checkin' => 'Absensi', 'assignment.submit' => 'Tugas', 'exam.submit' => 'Ujian'];
@endphp
<x-layouts.app title="Indikator pilot">
    <header class="page-head"><div class="row between"><div><h1>Indikator pilot</h1><p class="muted">{{ $days }} hari terakhir. Target mengikuti usulan awal di PRD.</p></div><div class="row">@foreach ([7, 30, 90] as $d)<a class="btn small" href="{{ route('admin.reports.indicators', ['hari' => $d]) }}" @if($d === $days) aria-current="page" @endif>{{ $d }} hari</a>@endforeach</div></div></header>
    <div class="sheet lines">@foreach ($rows as [$name, $value, $target, $detail])<div class="line"><div class="stack-s"><h2>{{ $name }}</h2><p class="muted small">{{ $detail }}</p></div><div class="row"><strong class="score">{{ $value !== null ? angka($value).'%' : '–' }}</strong>@if ($value === null)<span class="chip">Belum ada data</span>@elseif ($value >= $target)<span class="chip green">Target {{ $target }}% tercapai</span>@else<span class="chip red">Di bawah target {{ $target }}%</span>@endif</div></div>@endforeach</div>
    <div class="cols-2">
        <section class="stack"><h2>Ditolak dengan benar</h2><p class="muted small">Penolakan ini bukan kegagalan sistem, jadi tidak menurunkan angka di atas.</p>
            <ul class="sheet lines">@forelse ($reasons as $r)<li class="line"><div>{{ $areaText[$r->name] ?? $r->name }}: {{ $reasonText[$r->reason] ?? $r->reason }}</div><strong class="num">{{ $r->n }}</strong></li>@empty<li><x-empty title="Tidak ada penolakan" /></li>@endforelse</ul></section>
        <section class="stack"><h2>Gangguan jaringan saat ujian</h2><p class="muted small">Berapa kali perangkat siswa gagal menyimpan karena koneksi, lalu berhasil setelah mencoba lagi.</p><div class="sheet pad"><strong class="score">{{ $network }}</strong></div>
            <p class="muted small">Waktu rekap manual dan kepuasan pengguna tidak bisa diukur dari aplikasi. Catat waktu rekap sebelum pilot dan jalankan survei di akhir.</p></section>
    </div>
</x-layouts.app>
