<x-layouts.app title="Kelas">
    <header class="page-head"><div class="row between"><h1>Kelas</h1><a class="btn small" href="{{ route('student.assignments.index') }}"><x-icon name="clipboard" size="18" />Semua tugas</a></div></header>
    @forelse (['aktif' => 'Semester ini', 'lama' => 'Semester sebelumnya'] as $k => $heading)
        @continue (! $courses->has($k))
        <section class="stack">
            <h2>{{ $heading }}</h2>
            <ul class="sheet lines">
                @foreach ($courses[$k] as $c)
                    <li><a class="line" href="{{ route('student.courses.show', $c) }}"><div><div class="title">{{ $c->subject->name }}</div><div class="sub">{{ $c->teacher->user->name }}, {{ $c->classroom->name }}</div></div><span class="muted small nowrap">{{ $c->materials_count }} materi, {{ $c->assignments_count }} tugas</span></a></li>
                @endforeach
            </ul>
        </section>
    @empty
    @endforelse
    @if ($courses->isEmpty())<div class="sheet"><x-empty title="Belum ada kelas">Mata pelajaran muncul setelah admin mendaftarkanmu ke kelas.</x-empty></div>@endif
</x-layouts.app>
