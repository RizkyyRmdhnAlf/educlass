<x-layouts.app :title="$course->label">
    <header class="page-head"><a class="back" href="{{ route('teacher.courses.index') }}"><x-icon name="left" size="18" />Kelas</a>
        <h1>{{ $course->label }}</h1><p class="muted">{{ $roster->count() }} siswa, {{ $course->classroom->term->name }}</p></header>
    <nav class="tabs" aria-label="Bagian kelas">
        @foreach (['materi' => 'Materi', 'tugas' => 'Tugas', 'absensi' => 'Absensi', 'ujian' => 'Ujian', 'pengumuman' => 'Pengumuman', 'siswa' => 'Siswa'] as $k => $label)
            <a href="{{ route('teacher.courses.show', [$course, 'tab' => $k]) }}" @if($tab === $k) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($tab === 'materi')
        <div class="row between"><h2>Materi</h2><a class="btn primary small" href="{{ route('teacher.materials.create', $course) }}"><x-icon name="plus" size="18" />Tambah materi</a></div>
        <ul class="sheet lines">@forelse ($materials as $m)
            <li><a class="line" href="{{ route('teacher.materials.edit', $m) }}"><div><div class="title">{{ $m->title }}</div><div class="sub">{{ $m->published_at ? 'Terbit '.tgl_jam($m->published_at) : 'Dibuat '.tgl_jam($m->created_at) }}{{ $m->attachments_count ? ', '.$m->attachments_count.' berkas' : '' }}</div></div><x-chip :state="$m->published_at ? 'terbit' : 'draf'" /></a></li>
        @empty<li><x-empty title="Belum ada materi">Unggah PDF, tulis ringkasan, atau bagikan tautan untuk kelas ini.</x-empty></li>@endforelse</ul>

    @elseif ($tab === 'tugas')
        <div class="row between"><h2>Tugas</h2><a class="btn primary small" href="{{ route('teacher.assignments.create', $course) }}"><x-icon name="plus" size="18" />Buat tugas</a></div>
        <ul class="sheet lines">@forelse ($assignments as $a)
            <li><a class="line" href="{{ route('teacher.assignments.show', $a) }}"><div><div class="title">{{ $a->title }}</div><div class="sub">{{ $a->due_at ? 'Tenggat '.tgl_jam($a->due_at) : 'Tanpa tenggat' }}. Terkumpul {{ $a->submitted_count }} dari {{ $roster->count() }}, diperiksa {{ $a->graded_count }}</div></div><x-chip :state="$a->published_at ? 'terbit' : 'draf'" /></a></li>
        @empty<li><x-empty title="Belum ada tugas" /></li>@endforelse</ul>

    @elseif ($tab === 'absensi')
        <div class="row between"><h2>Sesi absensi</h2><button type="button" class="btn primary small" data-open="buka-sesi"><x-icon name="plus" size="18" />Buka sesi</button></div>
        <ul class="sheet lines">@forelse ($sessions as $s)
            @php $n = $s->records->countBy('status'); @endphp
            <li><a class="line" href="{{ route('teacher.attendance.show', $s) }}"><div><div class="title">{{ tgl_jam($s->starts_at) }}</div><div class="sub">{{ $s->title ? $s->title.'. ' : '' }}Hadir {{ ($n['hadir'] ?? 0) + ($n['terlambat'] ?? 0) }} dari {{ $roster->count() }}</div></div><x-chip :state="$s->state()" /></a></li>
        @empty<li><x-empty title="Belum ada sesi absensi" /></li>@endforelse</ul>
        <x-open-session :course="$course" :defaults="$defaults" />

    @elseif ($tab === 'ujian')
        <div class="row between"><h2>Ujian</h2><a class="btn primary small" href="{{ route('teacher.exams.create') }}"><x-icon name="plus" size="18" />Buat ujian</a></div>
        <ul class="sheet lines">@forelse ($exams as $e)
            <li><a class="line" href="{{ route('teacher.exams.show', $e) }}"><div><div class="title">{{ $e->title }}</div><div class="sub">{{ tgl_jam($e->starts_at) }}, {{ $e->duration_minutes }} menit</div></div><x-chip :state="$e->state()" /></a></li>
        @empty<li><x-empty title="Belum ada ujian" /></li>@endforelse</ul>

    @elseif ($tab === 'pengumuman')
        <div class="cols-2">
            <section class="stack"><h2>Pengumuman</h2>
                <div class="sheet lines">@forelse ($announcements as $n)
                    <article class="line"><div class="stack-s"><h3>{{ $n->title }}</h3><div class="prose">{{ teks($n->body) }}</div><p class="sub">{{ tgl_jam($n->published_at) }}</p></div><x-action :to="route('teacher.announcements.destroy', $n)" method="delete" confirm="Hapus pengumuman ini?" kind="link danger">Hapus</x-action></article>
                @empty<x-empty title="Belum ada pengumuman" />@endforelse</div>
            </section>
            <form method="post" action="{{ route('teacher.announcements.store', $course) }}" class="sheet pad stack">
                @csrf <h2>Tulis pengumuman</h2>
                <x-field name="title" label="Judul" maxlength="200" required />
                <x-field name="body" label="Isi" type="textarea" rows="5" required />
                <div><button class="btn primary"><x-icon name="megaphone" size="18" />Terbitkan</button></div>
                <p class="muted small">Semua siswa {{ $course->classroom->name }} langsung mendapat notifikasi.</p>
            </form>
        </div>

    @else
        <div class="row between"><h2>Daftar siswa</h2><a href="{{ route('teacher.recap', ['ruang' => $course->id]) }}">Buka rekap lengkap</a></div>
        <div class="sheet scroll" tabindex="0" role="region" aria-label="Tabel, bisa digeser ke samping"><table>
            <thead><tr><th>Nama</th><th>NIS</th>@foreach (\App\Models\AttendanceRecord::LETTERS as $k => $l)<th class="c"><abbr title="{{ \App\Models\AttendanceRecord::STATUSES[$k] }}">{{ $l }}</abbr></th>@endforeach</tr></thead>
            <tbody>@forelse ($roster as $s)
                @php $n = ($marks[$s->id] ?? collect())->countBy('status'); @endphp
                <tr><td class="strong">{{ $s->user->name }}</td><td class="num">{{ $s->nis }}</td>@foreach (\App\Models\AttendanceRecord::LETTERS as $k => $l)<td class="c {{ ($n[$k] ?? 0) ? '' : 'muted' }}">{{ $n[$k] ?? 0 }}</td>@endforeach</tr>
            @empty<tr><td colspan="7"><x-empty title="Belum ada siswa di kelas ini" /></td></tr>@endforelse</tbody>
        </table></div>
    @endif
</x-layouts.app>
