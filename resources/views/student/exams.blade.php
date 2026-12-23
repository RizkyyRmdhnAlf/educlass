<x-layouts.app title="Ujian">
    <header class="page-head"><h1>Ujian</h1></header>
    <section class="stack"><h2>Akan datang</h2>
        <ul class="sheet lines">
            @forelse ($upcoming as $e)
                @php $run = $e->attempts->first(fn ($a) => $a->isRunning()); $slot = $e->reschedules->first(); $at = $slot?->starts_at ?? $e->starts_at; @endphp
                <li><a class="line" href="{{ route('student.exams.show', $e) }}"><div><div class="title">{{ $e->title }}</div><div class="sub">{{ $e->subject->name }}, {{ $slot->duration_minutes ?? $e->duration_minutes }} menit</div><div class="sub">{{ $slot ? ucfirst($slot->kind).': ' : '' }}{{ $at->isPast() ? 'Dibuka sampai '.tgl_jam($slot->ends_at ?? $e->ends_at) : tgl_jam($at) }}</div></div>
                    @if ($run)<span class="chip ink">Lanjutkan</span>@elseif ($at->isPast())<span class="chip ink">Dibuka</span>@else<x-chip state="dijadwalkan" />@endif</a></li>
            @empty<li><x-empty title="Belum ada ujian terjadwal">Jadwal ujian muncul di sini setelah guru menerbitkannya.</x-empty></li>@endforelse
        </ul>
    </section>
    @if ($past->isNotEmpty())
    <section class="stack"><h2>Selesai</h2>
        <ul class="sheet lines">
            @foreach ($past as $e)
                @php $last = $e->attempts->reject->isRunning()->last(); @endphp
                <li><a class="line" href="{{ route('student.exams.show', $e) }}"><div><div class="title">{{ $e->title }}</div><div class="sub">{{ $e->subject->name }}, {{ tgl($e->starts_at) }}</div></div>
                    @if ($e->results_published_at && $last?->is_graded)<strong class="num">{{ angka($last->score) }}</strong>@elseif ($last)<span class="muted small">Menunggu hasil</span>@else<span class="muted small">Tidak diikuti</span>@endif</a></li>
            @endforeach
        </ul>
    </section>
    @endif
</x-layouts.app>
