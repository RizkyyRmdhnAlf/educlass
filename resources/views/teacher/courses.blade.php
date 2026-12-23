<x-layouts.app title="Kelas">
    <header class="page-head"><h1>Kelas yang diampu</h1></header>
    @forelse ($terms as $name => $courses)
        <section class="stack"><h2>{{ $name }}</h2>
            <ul class="sheet lines">@foreach ($courses as $c)
                <li><a class="line" href="{{ route('teacher.courses.show', $c) }}"><div><div class="title">{{ $c->label }}</div><div class="sub">{{ $c->student_count }} siswa</div></div><span class="muted small">{{ $c->materials_count }} materi, {{ $c->assignments_count }} tugas, {{ $c->sessions_count }} sesi absensi</span></a></li>
            @endforeach</ul>
        </section>
    @empty<div class="sheet"><x-empty title="Belum ada penugasan">Admin sekolah menetapkan kelas dan mapel yang kamu ampu.</x-empty></div>@endforelse
</x-layouts.app>
