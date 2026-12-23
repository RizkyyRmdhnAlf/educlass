<x-layouts.app title="Nilai">
    <header class="page-head"><h1>Nilai dan kehadiran</h1><p class="muted">Hanya nilai yang sudah diterbitkan guru. Ini bukan rapor resmi.</p></header>
    @forelse ($subjects as $s)
        <section class="sheet">
            <header><h2>{{ $s['name'] }}</h2>@if($s['average'] !== null)<span>Rata-rata tugas <strong class="num">{{ angka($s['average']) }}</strong></span>@endif</header>
            <div class="lines">
                @foreach ($s['exams'] as $a)
                    <a class="line" href="{{ route('student.attempts.result', $a) }}"><div><div class="title">{{ $a->exam->title }}</div><div class="sub">Ujian, {{ tgl($a->finished_at) }}</div></div><strong class="num">{{ angka($a->score) }}</strong></a>
                @endforeach
                @foreach ($s['tasks'] as $t)
                    <a class="line" href="{{ route('student.assignments.show', $t->assignment_id) }}"><div><div class="title">{{ $t->assignment->title }}</div><div class="sub">Tugas, bobot {{ $t->assignment->weight }}</div></div><strong class="num">{{ angka($t->score) }}</strong></a>
                @endforeach
                @if ($s['marks']->isNotEmpty())
                    <div class="line"><div class="stack-s"><span class="muted small">Kehadiran</span><div class="marks">@foreach ($s['marks'] as $r)<x-mark :status="$r->status" :title="tgl($r->session->starts_at)" />@endforeach</div></div></div>
                @endif
            </div>
        </section>
    @empty
        <div class="sheet"><x-empty title="Belum ada nilai yang terbit">Nilai tugas dan ujian muncul di sini setelah guru menerbitkannya.</x-empty></div>
    @endforelse
    @if ($subjects->isNotEmpty())<x-legend />@endif
</x-layouts.app>
