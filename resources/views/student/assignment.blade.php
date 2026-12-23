<x-layouts.app :title="$assignment->title">
    <header class="page-head">
        <a class="back" href="{{ route('student.courses.show', $assignment->course_id) }}"><x-icon name="left" size="18" />{{ $assignment->course->subject->name }}</a>
        <h1>{{ $assignment->title }}</h1>
        <p class="row"><span class="{{ $assignment->isPastDue() ? 'error' : 'muted' }}">{{ $assignment->due_at ? 'Tenggat '.tgl_jam($assignment->due_at).($assignment->isPastDue() ? ' (sudah lewat)' : '') : 'Tanpa tenggat' }}</span><x-chip :state="$submission?->statusFor(true) ?? 'belum'" /></p>
    </header>
    <div class="with-aside">
        <div class="stack-l">
            @if ($submission?->isGradePublished())
                <section class="sheet pad row" aria-label="Nilai">
                    <div class="score">{{ angka($submission->score) }}</div>
                    <div class="stack-s"><h2>Nilai dan umpan balik</h2><div class="prose">{{ $submission->feedback ? teks($submission->feedback) : 'Guru tidak menulis komentar.' }}</div></div>
                </section>
            @endif
            <section class="stack"><h2>Instruksi</h2><div class="sheet pad"><div class="prose">{{ teks($assignment->instructions) }}</div></div><x-files :items="$assignment->attachments" /></section>

            @if ($canSubmit)
            <section class="sheet pad stack">
                <div class="stack-s"><h2>{{ $submission?->latest_version ? 'Kirim versi baru' : 'Kumpulkan jawaban' }}</h2>
                    @if ($submission?->latest_version)<p class="muted small">Guru menilai versi terakhir. Versi sebelumnya tetap tersimpan.</p>@endif
                    @if ($assignment->isPastDue())<p class="error">Tenggat sudah lewat. Kiriman akan ditandai terlambat.</p>@endif
                    @unless ($assignment->allow_resubmit)<p class="muted small">Tugas ini hanya bisa dikirim satu kali.</p>@endunless
                </div>
                <form method="post" action="{{ route('student.assignments.submit', $assignment) }}" enctype="multipart/form-data" class="stack" data-upload>
                    @csrf <input type="hidden" name="key" value="{{ $key }}">
                    <x-field name="text" label="Jawaban teks" type="textarea" rows="6" />
                    <x-upload :max-mb="$maxMb" :types="$types" label="Berkas jawaban" />
                    <div class="stack-s" data-progress hidden><div class="meter"><i></i></div><p class="small" data-progress-text role="status">Mengunggah…</p></div>
                    <div><button class="btn primary"><x-icon name="upload" size="18" />Kumpulkan</button></div>
                </form>
            </section>
            @elseif (! ($submission?->latest_version))
                <div class="note bad"><x-icon name="lock" /><div>Tenggat sudah lewat dan tugas ini tidak menerima pengumpulan terlambat.</div></div>
            @endif
        </div>
        <aside class="stack"><h2>Riwayat pengumpulan</h2>
            <div class="sheet lines">
                @forelse ($submission?->versions ?? [] as $v)
                    <div class="line"><div class="stack-s">
                        <div class="row"><strong>Versi {{ $v->version }}</strong>@if($v->is_late)<x-chip state="terlambat" />@endif</div>
                        <div class="sub">{{ tgl_jam($v->submitted_at) }}<br>Tanda terima <strong class="num">{{ $v->receipt }}</strong></div>
                        @if ($v->text)<details><summary>Lihat jawaban teks</summary><div class="answer-text">{{ $v->text }}</div></details>@endif
                        @foreach ($v->attachments as $f)<a href="{{ route('attachments.show', $f) }}">{{ $f->name }}</a>@endforeach
                    </div></div>
                @empty<x-empty title="Belum ada pengumpulan" />@endforelse
            </div>
        </aside>
    </div>
</x-layouts.app>
