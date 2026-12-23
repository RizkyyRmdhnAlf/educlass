<x-layouts.app :title="'Hasil '.$exam->title">
    <header class="page-head"><a class="back" href="{{ route('student.exams.show', $exam) }}"><x-icon name="left" size="18" />{{ $exam->title }}</a><h1>Hasil ujian</h1></header>
    <section class="sheet pad row"><div class="score">{{ angka($attempt->score) }}</div><div><strong>{{ angka($attempt->points_earned) }} dari {{ angka($attempt->points_total) }} poin</strong><p class="muted">{{ $exam->subject->name }}, selesai {{ tgl_jam($attempt->finished_at) }}</p></div></section>
    @if ($review)
        <section class="stack"><h2>Pembahasan</h2>
            @foreach ($questions as $q)
                <x-question-review :q="$q" :number="$loop->iteration" :answer="$answers[$q->id] ?? null" :option-order="$attempt->option_order[$q->id] ?? []" :image="$q->image_path ? route('student.attempts.image', [$attempt, $q]) : null" />
            @endforeach
        </section>
    @else
        @if ($essays->isNotEmpty())<section class="stack"><h2>Komentar guru</h2><div class="sheet lines">@foreach ($essays as $a)<div class="line"><div class="stack-s"><strong>{{ Str::limit($a->question->body, 120) }}</strong><div class="prose">{{ teks($a->feedback) }}</div></div><span class="num">{{ angka($a->points) }} poin</span></div>@endforeach</div></section>@endif
        <p class="muted">Guru tidak menampilkan kunci dan pembahasan untuk ujian ini.</p>
    @endif
</x-layouts.app>
