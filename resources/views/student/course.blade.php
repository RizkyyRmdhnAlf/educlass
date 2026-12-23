<x-layouts.app :title="$course->subject->name">
    <header class="page-head">
        <a class="back" href="{{ route('student.courses.index') }}"><x-icon name="left" size="18" />Kelas</a>
        <h1>{{ $course->subject->name }}</h1>
        <p class="muted">{{ $course->teacher->user->name }}, kelas {{ $course->classroom->name }}@if($course->schedules->isNotEmpty()). {{ $course->schedules->map(fn ($s) => \App\Models\ClassSchedule::DAYS[$s->weekday].' '.str_replace(':', '.', $s->starts))->join(', ', ' dan ') }}@endif</p>
    </header>
    <div class="with-aside">
        <div class="stack-l">
            <section class="stack" id="materi"><h2>Materi</h2>
                <ul class="sheet lines">
                    @forelse ($materials as $m)
                        <li><a class="line" href="{{ route('student.materials.show', $m) }}"><div><div class="title">{{ $m->title }}</div><div class="sub">{{ tgl($m->published_at) }}{{ $m->attachments_count ? ', '.$m->attachments_count.' berkas' : '' }}{{ $m->link ? ', tautan' : '' }}</div></div><x-icon name="right" /></a></li>
                    @empty<li><x-empty title="Belum ada materi" /></li>@endforelse
                </ul>
            </section>
            <section class="stack" id="tugas"><h2>Tugas</h2>
                <ul class="sheet lines">
                    @forelse ($assignments as $a)
                        @php $s = $a->submissions->first(); @endphp
                        <li><a class="line" href="{{ route('student.assignments.show', $a) }}"><div><div class="title">{{ $a->title }}</div><div class="sub">{{ $a->due_at ? 'Tenggat '.tgl_jam($a->due_at) : 'Tanpa tenggat' }}</div></div><x-chip :state="$s?->statusFor(true) ?? 'belum'" /></a></li>
                    @empty<li><x-empty title="Belum ada tugas" /></li>@endforelse
                </ul>
            </section>
            <section class="stack" id="ujian"><h2>Ujian</h2>
                <ul class="sheet lines">
                    @forelse ($exams as $e)
                        <li><a class="line" href="{{ route('student.exams.show', $e) }}"><div><div class="title">{{ $e->title }}</div><div class="sub">{{ tgl_jam($e->starts_at) }}, {{ $e->duration_minutes }} menit</div></div><x-chip :state="$e->state()" /></a></li>
                    @empty<li><x-empty title="Belum ada ujian" /></li>@endforelse
                </ul>
            </section>
        </div>
        <aside class="stack" id="pengumuman"><h2>Pengumuman</h2>
            <div class="sheet lines">
                @forelse ($announcements as $n)
                    <article class="line"><div class="stack-s"><h3>{{ $n->title }}</h3><div class="prose">{{ teks($n->body) }}</div><p class="sub">{{ tgl_jam($n->published_at) }}</p></div></article>
                @empty<x-empty title="Belum ada pengumuman" />@endforelse
            </div>
        </aside>
    </div>
</x-layouts.app>
