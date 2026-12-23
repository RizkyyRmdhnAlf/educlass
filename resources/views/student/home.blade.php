<x-layouts.app title="Beranda">
    <header class="page-head">
        <h1>{{ now()->translatedFormat('l, j F Y') }}</h1>
        <p class="muted">{{ $student->user->name }}{{ $classroom ? ', kelas '.$classroom->name : '' }}</p>
    </header>

    @unless ($classroom)
        <div class="note warn"><x-icon name="info" /><div>Kamu belum terdaftar di kelas mana pun semester ini. Hubungi admin sekolah.</div></div>
    @endunless

    @foreach ($openSessions as $session)
        @php $mine = $session->records->first(); @endphp
        <section class="sheet {{ $mine ? '' : 'live' }} pad">
            <div class="row between">
                <div>
                    <h2>Absensi {{ $session->course->subject->name }}</h2>
                    @if ($mine)
                        <p class="muted">Tercatat pukul {{ jam($mine->checked_in_at ?? $mine->created_at) }}.</p>
                    @elseif (now()->lte($session->late_at))
                        <p>Dibuka sampai {{ jam($session->ends_at) }}. Lewat {{ jam($session->late_at) }} dihitung terlambat.</p>
                    @else
                        <p>Batas hadir {{ jam($session->late_at) }} sudah lewat. Masih bisa absen sampai {{ jam($session->ends_at) }} sebagai terlambat.</p>
                    @endif
                </div>
                @if ($mine)<x-chip :state="$mine->status" />@else<a class="btn primary" href="{{ route('student.attendance') }}"><x-icon name="scan" />Isi absensi</a>@endif
            </div>
        </section>
    @endforeach

    <div class="with-aside">
        <div class="stack-l">
            <section class="stack">
                <div class="row between"><h2>Pelajaran hari ini</h2><a href="{{ route('student.schedule') }}">Jadwal dan agenda</a></div>
                <ul class="sheet lines">
                    @forelse ($today as $slot)
                        @php $now = now()->format('H:i'); $active = $slot->starts <= $now && $now < $slot->ends; @endphp
                        <li><a class="line lead {{ $active ? 'now' : '' }}" href="{{ route('student.courses.show', $slot->course_id) }}">
                            <span class="num {{ $slot->ends <= $now ? 'muted' : 'strong' }}">{{ str_replace(':', '.', $slot->starts) }}<br><span class="muted small">{{ str_replace(':', '.', $slot->ends) }}</span></span>
                            <div><div class="title">{{ $slot->course->subject->name }}</div><div class="sub">{{ $slot->course->teacher->user->name }}{{ $slot->room ? ', '.$slot->room : '' }}</div></div>
                            @if ($active)<span class="chip">Sekarang</span>@endif
                        </a></li>
                    @empty
                        <li><x-empty title="Tidak ada pelajaran hari ini" /></li>
                    @endforelse
                </ul>
            </section>

            <section class="stack">
                <div class="row between"><h2>Tugas berikutnya</h2><a href="{{ route('student.assignments.index') }}">Semua tugas</a></div>
                <ul class="sheet lines">
                    @forelse ($assignments as $a)
                        <li><a class="line" href="{{ route('student.assignments.show', $a) }}">
                            <div><div class="title">{{ $a->title }}</div><div class="sub">{{ $a->course->subject->name }}</div></div>
                            <span class="small {{ $a->isPastDue() || $a->due_at?->isToday() ? 'error' : 'muted' }}">{{ $a->due_at ? ($a->isPastDue() ? 'Lewat tenggat' : tgl_jam($a->due_at)) : 'Tanpa tenggat' }}</span>
                        </a></li>
                    @empty
                        <li><x-empty title="Semua tugas sudah dikumpulkan" /></li>
                    @endforelse
                </ul>
            </section>
        </div>

        <aside class="stack-l">
            <section class="stack">
                <h2>Ujian terjadwal</h2>
                <ul class="sheet lines">
                    @forelse ($exams as $exam)
                        <li><a class="line" href="{{ route('student.exams.show', $exam) }}"><div><div class="title">{{ $exam->title }}</div><div class="sub">{{ $exam->subject->name }}, {{ $exam->duration_minutes }} menit</div><div class="sub">{{ $exam->state() === 'berlangsung' ? 'Dibuka sampai '.jam($exam->ends_at) : tgl_jam($exam->starts_at) }}</div></div>@if($exam->state() === 'berlangsung')<span class="chip ink">Dibuka</span>@endif</a></li>
                    @empty
                        <li><x-empty title="Belum ada ujian terjadwal" /></li>
                    @endforelse
                </ul>
            </section>
            <section class="stack">
                <h2>Materi terbaru</h2>
                <ul class="sheet lines">
                    @forelse ($materials as $m)
                        <li><a class="line" href="{{ route('student.materials.show', $m) }}"><div><div class="title">{{ $m->title }}</div><div class="sub">{{ $m->course->subject->name }}, {{ tgl($m->published_at) }}</div></div></a></li>
                    @empty
                        <li><x-empty title="Belum ada materi" /></li>
                    @endforelse
                </ul>
            </section>
            @if ($announcements->isNotEmpty())
            <section class="stack">
                <h2>Pengumuman</h2>
                <ul class="sheet lines">
                    @foreach ($announcements as $n)
                        <li><a class="line" href="{{ route('student.courses.show', $n->course_id) }}#pengumuman"><div><div class="title">{{ $n->title }}</div><div class="sub">{{ $n->course->subject->name }}, {{ tgl($n->published_at) }}</div></div></a></li>
                    @endforeach
                </ul>
            </section>
            @endif
        </aside>
    </div>
</x-layouts.app>
