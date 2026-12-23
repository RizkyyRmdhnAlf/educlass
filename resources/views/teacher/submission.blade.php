<x-layouts.app :title="$submission->student->user->name">
    <header class="page-head"><a class="back" href="{{ route('teacher.assignments.show', $submission->assignment_id) }}"><x-icon name="left" size="18" />{{ $submission->assignment->title }}</a><h1>{{ $submission->student->user->name }}</h1><p class="muted">{{ $submission->assignment->course->label }}. {{ $remaining }} jawaban lain menunggu diperiksa.</p></header>
    <div class="with-aside">
        <section class="stack">
            @foreach ($submission->versions as $v)
                <article class="sheet"><header><h2>Versi {{ $v->version }}{{ $loop->first && $submission->versions->count() > 1 ? ' (terbaru)' : '' }}</h2><span class="row muted small">{{ tgl_jam($v->submitted_at) }}@if($v->is_late)<x-chip state="terlambat" />@endif</span></header>
                    <div class="pad stack">@if($v->text)<div class="answer-text">{{ $v->text }}</div>@endif<x-files :items="$v->attachments" /></div></article>
            @endforeach
        </section>
        <aside><form method="post" action="{{ route('teacher.submissions.grade', $submission) }}" class="sheet pad stack">
            @csrf @method('put') <input type="hidden" name="version" value="{{ $submission->latest_version }}">
            <h2>Penilaian</h2>
            @if ($submission->gradeIsStale())<p class="error">Nilai sekarang untuk versi {{ $submission->graded_version }}. Siswa sudah mengirim versi {{ $submission->latest_version }}.</p>@endif
            <x-field name="score" label="Nilai (0–100)" type="number" min="0" max="100" step="0.01" inputmode="decimal" class="narrow" :value="$submission->score" required />
            <x-field name="feedback" label="Komentar untuk siswa" type="textarea" rows="5" :value="$submission->feedback" />
            @if ($submission->isGradePublished())<p class="muted small">Nilai sudah terbit. Perubahan langsung terlihat siswa dan dicatat.</p>
            @else<x-check name="publish" label="Langsung terbitkan ke siswa" />@endif
            <div class="form-actions"><button class="btn primary">Simpan nilai</button>@if($nextId)<button class="btn" name="next" value="{{ $nextId }}">Simpan, lanjut berikutnya</button>@endif</div>
        </form></aside>
    </div>
</x-layouts.app>
