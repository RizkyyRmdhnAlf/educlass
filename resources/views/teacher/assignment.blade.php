@php $waiting = $submissions->filter(fn ($s) => $s->isGraded() && ! $s->grade_published_at)->count(); $in = $submissions->filter(fn ($s) => $s->latest_version > 0)->count(); @endphp
<x-layouts.app :title="$assignment->title">
    <header class="page-head"><a class="back" href="{{ route('teacher.courses.show', [$assignment->course_id, 'tab' => 'tugas']) }}"><x-icon name="left" size="18" />{{ $assignment->course->label }}</a>
        <div class="row between"><div><h1>{{ $assignment->title }}</h1><p class="muted">{{ $assignment->due_at ? 'Tenggat '.tgl_jam($assignment->due_at) : 'Tanpa tenggat' }}, bobot {{ $assignment->weight }}</p></div><div class="row"><x-chip :state="$assignment->published_at ? 'terbit' : 'draf'" /><a class="btn small" href="{{ route('teacher.assignments.edit', $assignment) }}"><x-icon name="edit" size="18" />Ubah tugas</a></div></div></header>
    <details class="sheet pad"><summary>Instruksi dan lampiran</summary><div class="stack"><div class="prose">{{ teks($assignment->instructions) }}</div><x-files :items="$assignment->attachments" /></div></details>
    <section class="stack">
        <div class="row between"><h2>Pengumpulan: {{ $in }} dari {{ $roster->count() }} siswa</h2>
            @if ($waiting)<x-action :to="route('teacher.assignments.publish', $assignment)" kind="primary small" confirm="Terbitkan {{ $waiting }} nilai? Siswa langsung bisa melihat nilai dan komentarnya.">Terbitkan {{ $waiting }} nilai</x-action>@endif</div>
        <ul class="sheet lines">
            @foreach ($roster as $s)
                @php $sub = $submissions->get($s->id); @endphp
                @if ($sub?->latest_version)
                    <li><a class="line" href="{{ route('teacher.submissions.show', $sub) }}"><div><div class="title">{{ $s->user->name }}</div><div class="sub">{{ tgl_jam($sub->submitted_at) }}, versi {{ $sub->latest_version }}{{ $sub->is_late ? ', terlambat' : '' }}{{ $sub->gradeIsStale() ? '. Ada versi baru setelah dinilai' : '' }}</div></div>
                        <div class="row">@if($sub->isGraded())<strong class="num">{{ angka($sub->score) }}</strong>@unless($sub->grade_published_at)<span class="chip">Belum terbit</span>@endunless @endif<x-chip :state="$sub->statusFor(false)" /></div></a></li>
                @else<li class="line"><div>{{ $s->user->name }}</div><x-chip state="belum" /></li>@endif
            @endforeach
        </ul>
    </section>
</x-layouts.app>
