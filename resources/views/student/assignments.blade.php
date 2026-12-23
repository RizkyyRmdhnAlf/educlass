<x-layouts.app title="Tugas">
    <header class="page-head"><a class="back" href="{{ route('student.courses.index') }}"><x-icon name="left" size="18" />Kelas</a><h1>Tugas</h1></header>
    <section class="stack"><h2>Belum dikumpulkan</h2>
        <ul class="sheet lines">
            @forelse ($todo as $a)
                <li><a class="line" href="{{ route('student.assignments.show', $a) }}"><div><div class="title">{{ $a->title }}</div><div class="sub">{{ $a->course->subject->name }}</div></div><span class="small {{ $a->isPastDue() ? 'error' : 'muted' }}">{{ $a->due_at ? ($a->isPastDue() ? ($a->allow_late ? 'Lewat tenggat, masih diterima' : 'Sudah ditutup') : tgl_jam($a->due_at)) : 'Tanpa tenggat' }}</span></a></li>
            @empty<li><x-empty title="Semua tugas sudah dikumpulkan" /></li>@endforelse
        </ul>
    </section>
    @if ($done->isNotEmpty())
    <section class="stack"><h2>Sudah dikumpulkan</h2>
        <ul class="sheet lines">
            @foreach ($done as $a)
                @php $s = $a->submissions->first(); @endphp
                <li><a class="line" href="{{ route('student.assignments.show', $a) }}"><div><div class="title">{{ $a->title }}</div><div class="sub">{{ $a->course->subject->name }}, dikirim {{ tgl_jam($s->submitted_at) }}</div></div><div class="row">@if($s->isGradePublished())<strong class="num">{{ angka($s->score) }}</strong>@endif<x-chip :state="$s->statusFor(true)" /></div></a></li>
            @endforeach
        </ul>
    </section>
    @endif
</x-layouts.app>
