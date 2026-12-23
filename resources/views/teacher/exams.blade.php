<x-layouts.app title="Ujian">
    <header class="page-head"><div class="row between"><h1>Ujian</h1><a class="btn primary" href="{{ route('teacher.exams.create') }}"><x-icon name="plus" />Buat ujian</a></div></header>
    <section class="sheet"><ul class="lines">
        @forelse ($exams as $e)
            <li><a class="line" href="{{ route('teacher.exams.show', $e) }}"><div><div class="title">{{ $e->title }}</div><div class="sub">{{ $e->subject->name }}, {{ $e->courses->map(fn ($c) => $c->classroom->name)->join(', ') }}</div><div class="sub">{{ tgl_jam($e->starts_at) }}, {{ $e->duration_minutes }} menit, {{ $e->questions_count }} soal</div></div><x-chip :state="$e->state()" /></a></li>
        @empty<li><x-empty title="Belum ada ujian">Buat ujian, ambil soal dari bank soal, lalu jadwalkan untuk kelas.</x-empty></li>@endforelse
    </ul>{{ $exams->links() }}</section>
</x-layouts.app>
