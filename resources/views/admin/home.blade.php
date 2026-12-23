<x-layouts.app title="Beranda">
    <header class="page-head"><h1>{{ now()->translatedFormat('l, j F Y') }}</h1><p class="muted">{{ $term ? 'Semester aktif: '.$term->name : 'Belum ada semester aktif' }}</p></header>
    @unless ($term)<div class="note warn"><x-icon name="alert" /><div>Buat semester dulu, lalu kelas, mapel, dan penugasan guru. <a href="{{ route('admin.terms.index') }}">Buat semester</a></div></div>@endunless
    @if ($term && $withoutClass)<div class="note warn"><x-icon name="info" /><div>{{ $withoutClass }} siswa aktif belum punya kelas di semester ini. <a href="{{ route('admin.classes.index') }}">Atur kelas</a></div></div>@endif
    <section class="sheet tally">
        <div><b>{{ $counts['student'] ?? 0 }}</b><span>Siswa aktif</span></div><div><b>{{ $counts['teacher'] ?? 0 }}</b><span>Guru aktif</span></div><div><b>{{ $classCount }}</b><span>Kelas</span></div><div><b>{{ $courseCount }}</b><span>Penugasan</span></div><div><b>{{ $ungraded }}</b><span>Tugas belum dinilai</span></div>
    </section>
    <div class="with-aside">
        <div class="stack-l">
            <section class="stack"><h2>Kehadiran hari ini ({{ $todaySessions }} sesi)</h2>
                <div class="sheet tally">@foreach (\App\Models\AttendanceRecord::STATUSES as $k => $l)<div><b>{{ $todayMarks[$k] ?? 0 }}</b><span>{{ $l }}</span></div>@endforeach</div>
                @if ($openSessions->isNotEmpty())<ul class="sheet lines">@foreach ($openSessions as $s)<li class="line"><div><div class="strong">{{ $s->course->label }}</div><div class="sub">{{ $s->course->teacher->user->name }}, ditutup {{ jam($s->ends_at) }}</div></div><span>{{ $s->records_count }} tercatat</span></li>@endforeach</ul>@endif
            </section>
            <section class="stack"><div class="row between"><h2>Ujian berjalan dan mendatang</h2><a href="{{ route('admin.exams.index') }}">Semua ujian</a></div>
                <ul class="sheet lines">@forelse ($exams as $e)<li class="line"><div><div class="strong">{{ $e->title }}</div><div class="sub">{{ $e->teacher->user->name }}, {{ $e->courses->map(fn ($c) => $c->classroom->name)->join(', ') }}. {{ tgl_jam($e->starts_at) }}</div></div><x-chip :state="$e->state()" /></li>@empty<li><x-empty title="Belum ada ujian terjadwal" /></li>@endforelse</ul></section>
        </div>
        <aside class="stack"><div class="row between"><h2>Aktivitas terakhir</h2><a href="{{ route('admin.audit') }}">Log audit</a></div>
            <ul class="sheet lines">@forelse ($logs as $l)<li class="line"><div><div>{{ $l->summary }}</div><div class="sub">{{ $l->actor_name }}, {{ tgl_jam($l->created_at) }}</div></div></li>@empty<li><x-empty title="Belum ada aktivitas" /></li>@endforelse</ul></aside>
    </div>
</x-layouts.app>
