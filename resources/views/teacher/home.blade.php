<x-layouts.app title="Beranda">
    <header class="page-head"><div class="row between"><div><h1>{{ now()->translatedFormat('l, j F Y') }}</h1><p class="muted">{{ $teacher->user->name }}</p></div>
        @if ($courses->isNotEmpty())<button type="button" class="btn primary" data-open="buka-sesi"><x-icon name="scan" />Buka sesi absensi</button>@endif</div></header>

    @foreach ($openSessions as $s)
        <a class="sheet live line" href="{{ route('teacher.attendance.show', $s) }}"><div><div class="title">Absensi {{ $s->course->label }} sedang dibuka</div><div class="sub">{{ $s->records_count }} siswa tercatat, ditutup pukul {{ jam($s->ends_at) }}</div></div><x-icon name="right" /></a>
    @endforeach

    <div class="with-aside">
        <div class="stack-l">
            <section class="stack"><h2>Mengajar hari ini</h2>
                <ul class="sheet lines">
                    @forelse ($today as $slot)
                        @php $now = now()->format('H:i'); $active = $slot->starts <= $now && $now < $slot->ends; @endphp
                        <li class="line lead {{ $active ? 'now' : '' }}"><span class="num {{ $slot->ends <= $now ? 'muted' : 'strong' }}">{{ str_replace(':', '.', $slot->starts) }}<br><span class="muted small">{{ str_replace(':', '.', $slot->ends) }}</span></span>
                            <div><a class="strong" href="{{ route('teacher.courses.show', $slot->course_id) }}">{{ $slot->course->label }}</a><div class="sub">{{ $slot->room }}</div></div>
                            @if ($todaySessions->has($slot->course_id))<a class="btn small" href="{{ route('teacher.attendance.show', $todaySessions[$slot->course_id]) }}">Lihat absensi</a>
                            @else<button type="button" class="btn small" data-open="buka-sesi" data-pick-course="{{ $slot->course_id }}">Buka absensi</button>@endif</li>
                    @empty<li><x-empty title="Tidak ada jadwal mengajar hari ini" /></li>@endforelse
                </ul>
            </section>
            <section class="stack"><h2>Perlu diperiksa</h2>
                <ul class="sheet lines">
                    @foreach ($ungraded as $id => $subs)
                        <li><a class="line" href="{{ route('teacher.assignments.show', $id) }}"><div><div class="title">{{ $subs->first()->assignment->title }}</div><div class="sub">Tugas, {{ $subs->first()->assignment->course->label }}</div></div><strong class="nowrap">{{ $subs->count() }} jawaban</strong></a></li>
                    @endforeach
                    @foreach ($essays as $id => $list)
                        <li><a class="line" href="{{ route('teacher.exams.show', $id) }}#peserta"><div><div class="title">{{ $list->first()->exam->title }}</div><div class="sub">Esai ujian, {{ $list->first()->exam->subject->name }}</div></div><strong class="nowrap">{{ $list->count() }} siswa</strong></a></li>
                    @endforeach
                    @if ($ungraded->isEmpty() && $essays->isEmpty())<li><x-empty title="Semua jawaban sudah diperiksa" /></li>@endif
                </ul>
            </section>
        </div>
        <aside class="stack-l">
            <section class="stack"><h2>Ujian terdekat</h2>
                <ul class="sheet lines">
                    @forelse ($exams as $e)
                        <li><a class="line" href="{{ route('teacher.exams.show', $e) }}"><div><div class="title">{{ $e->title }}</div><div class="sub">{{ $e->courses->map(fn ($c) => $c->classroom->name)->join(', ') }}</div><div class="sub">{{ tgl_jam($e->starts_at) }}</div></div><x-chip :state="$e->state()" /></a></li>
                    @empty<li><x-empty title="Belum ada ujian terjadwal" /></li>@endforelse
                </ul>
            </section>
            <section class="stack"><h2>Kelas yang diampu</h2>
                <ul class="sheet lines">
                    @forelse ($courses as $c)<li><a class="line" href="{{ route('teacher.courses.show', $c) }}"><div class="title">{{ $c->label }}</div><x-icon name="right" /></a></li>
                    @empty<li><x-empty title="Belum ada penugasan">Admin sekolah menetapkan kelas dan mapel yang kamu ampu.</x-empty></li>@endforelse
                </ul>
            </section>
        </aside>
    </div>
    @if ($courses->isNotEmpty())<x-open-session :courses="$courses" :defaults="['late' => \App\Support\Settings::int('attendance_late_minutes'), 'duration' => \App\Support\Settings::int('attendance_duration_minutes')]" />@endif
</x-layouts.app>
