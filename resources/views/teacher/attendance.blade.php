<x-layouts.app title="Absensi">
    <header class="page-head"><div class="row between"><h1>Absensi</h1>@if ($courses->isNotEmpty())<button type="button" class="btn primary" data-open="buka-sesi"><x-icon name="plus" />Buka sesi</button>@endif</div></header>
    <section class="sheet">
        <ul class="lines">@forelse ($sessions as $s)
            @php $n = $s->records->countBy('status'); @endphp
            <li><a class="line" href="{{ route('teacher.attendance.show', $s) }}"><div><div class="title">{{ $s->course->label }}</div><div class="sub">{{ tgl_jam($s->starts_at) }}{{ $s->title ? ', '.$s->title : '' }}</div><div class="sub">Hadir {{ $n['hadir'] ?? 0 }}, terlambat {{ $n['terlambat'] ?? 0 }}, izin {{ $n['izin'] ?? 0 }}, sakit {{ $n['sakit'] ?? 0 }}, alpa {{ $n['alpa'] ?? 0 }}</div></div><x-chip :state="$s->state()" /></a></li>
        @empty<li><x-empty title="Belum ada sesi absensi">Buka sesi saat pelajaran dimulai, lalu tampilkan QR-nya ke kelas.</x-empty></li>@endforelse</ul>
        {{ $sessions->links() }}
    </section>
    @if ($courses->isNotEmpty())<x-open-session :courses="$courses" :defaults="$defaults" />@endif
</x-layouts.app>
