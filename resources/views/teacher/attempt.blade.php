@php $img = fn ($q) => $q->image_path ? route($readonly ? 'admin.exams.image' : 'teacher.exams.image', [$exam, $q]) : null; $essay = $exam->questions->where('type', 'esai'); @endphp
<x-layouts.app :title="$attempt->student->user->name">
    <header class="page-head"><a class="back" href="{{ $readonly ? route('admin.exams.answers', $exam) : route('teacher.exams.show', $exam).'#peserta' }}"><x-icon name="left" size="18" />{{ $exam->title }}</a><h1>{{ $attempt->student->user->name }}</h1>
        <p class="muted">{{ \App\Models\ExamAttempt::KINDS[$attempt->kind] }}, selesai {{ tgl_jam($attempt->finished_at) }}{{ $attempt->status === 'waktu_habis' ? ' (waktu habis)' : '' }}. {{ $readonly ? 'Kunjungan ini dicatat di log audit.' : ($remaining ? $remaining.' siswa lain menunggu diperiksa.' : '') }}</p></header>
    <section class="sheet pad row"><div class="score">{{ $attempt->is_graded ? angka($attempt->score) : '–' }}</div><div><strong>{{ angka($attempt->points_earned) }} dari {{ angka($attempt->points_total) }} poin{{ $attempt->is_graded ? '' : ' sementara' }}</strong><p class="muted">{{ $attempt->is_graded ? 'Semua jawaban sudah dinilai.' : 'Nilai belum final. Isi poin esai di bawah.' }}</p></div></section>
    @if ($readonly)
        @foreach ($exam->questions as $q)<x-question-review heading="h2" :q="$q" :number="$loop->iteration" :answer="$answers[$q->id] ?? null" :option-order="$attempt->option_order[$q->id] ?? []" :image="$img($q)" />@endforeach
    @else
    <form method="post" action="{{ route('teacher.attempts.grade', $attempt) }}" class="stack">@csrf @method('put')
        @foreach ($exam->questions->sortBy(fn ($q) => $q->type === 'esai' ? 0 : 1) as $q)
            @php $a = $answers[$q->id] ?? null; @endphp
            <x-question-review heading="h2" :q="$q" :number="$exam->questions->search(fn ($x) => $x->id === $q->id) + 1" :answer="$a" :option-order="$attempt->option_order[$q->id] ?? []" :image="$img($q)">
                @if ($q->type === 'esai' && $a)
                    <div class="pair"><x-field name="grades[{{ $a->id }}][points]" :label="'Poin (0–'.angka($q->points).')'" type="number" min="0" :max="$q->points" step="0.25" :value="$a->graded_at ? $a->points : null" class="narrow" />
                    <x-field name="grades[{{ $a->id }}][feedback]" label="Komentar" type="textarea" rows="2" :value="$a->feedback" /></div>
                @endif
            </x-question-review>
        @endforeach
        @if ($essay->isNotEmpty())<div class="form-actions"><button class="btn primary">Simpan penilaian</button>@if($nextId)<button class="btn" name="next" value="{{ $nextId }}">Simpan, lanjut berikutnya</button>@endif</div>@endif
    </form>
    @endif
</x-layouts.app>
