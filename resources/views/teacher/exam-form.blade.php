@php $picked = collect(old('course_ids', $exam->exists ? $exam->courses->pluck('id')->all() : []))->map(fn ($v) => (int) $v); @endphp
<x-layouts.app :title="$exam->exists ? 'Ubah ujian' : 'Buat ujian'">
    <header class="page-head"><a class="back" href="{{ $exam->exists ? route('teacher.exams.show', $exam) : route('teacher.exams.index') }}"><x-icon name="left" size="18" />{{ $exam->exists ? $exam->title : 'Ujian' }}</a><h1>{{ $exam->exists ? 'Ubah ujian' : 'Buat ujian' }}</h1></header>
    @if ($courses->isEmpty())<div class="sheet"><x-empty title="Belum ada kelas yang diampu">Admin sekolah perlu menetapkan penugasanmu dulu.</x-empty></div>@else
    <form method="post" action="{{ $exam->exists ? route('teacher.exams.update', $exam) : route('teacher.exams.store') }}" class="sheet pad stack">
        @csrf @if($exam->exists) @method('put') @endif
        <x-field name="title" label="Judul ujian" :value="$exam->title" maxlength="200" placeholder="Penilaian Tengah Semester: Fungsi Kuadrat" required />
        <fieldset class="stack-s"><legend class="label">Kelas peserta</legend><p class="muted small">Boleh lebih dari satu kelas, asalkan mapelnya sama.</p>
            @foreach ($courses as $group)<div class="row"><span class="strong">{{ $group->first()->subject->name }}</span>@foreach ($group as $c)<label class="row"><input type="checkbox" name="course_ids[]" value="{{ $c->id }}" @checked($picked->contains($c->id))> {{ $c->classroom->name }}</label>@endforeach</div>@endforeach
            @error('course_ids')<p class="error">{{ $message }}</p>@enderror</fieldset>
        <div class="pair">
            <x-field name="starts_at" label="Dibuka" type="datetime-local" :value="input_waktu($exam->starts_at)" required />
            <x-field name="ends_at" label="Ditutup" type="datetime-local" :value="input_waktu($exam->ends_at)" required />
            <x-field name="duration_minutes" label="Durasi (menit)" type="number" min="1" max="600" :value="$exam->duration_minutes" hint="Siswa selesai saat durasinya habis atau ujian ditutup, mana yang lebih dulu." required />
            <x-field name="max_attempts" label="Batas percobaan" type="number" min="1" max="5" :value="$exam->max_attempts" hint="Umumnya 1. Bila lebih, percobaan terakhir yang dihitung." required />
        </div>
        @if ($periods->isNotEmpty() || $periodRequired)<x-field name="exam_period_id" :label="$periodRequired ? 'Periode ujian' : 'Periode ujian (opsional)'" :value="$exam->exam_period_id" :options="$periods->mapWithKeys(fn ($p) => [$p->id => $p->name.' ('.tgl($p->starts_at).' sampai '.tgl($p->ends_at).')'])"><option value="">Di luar periode</option></x-field>@endif
        <x-field name="instructions" label="Aturan tambahan (opsional)" type="textarea" rows="4" :value="$exam->instructions" hint="Tampil sebelum siswa menekan Mulai." />
        <div><x-check name="shuffle_questions" label="Acak urutan soal" :checked="$exam->shuffle_questions" /><x-check name="shuffle_options" label="Acak urutan pilihan jawaban" :checked="$exam->shuffle_options" />
        @if ($reviewAllowed)<x-check name="show_review" label="Tampilkan kunci dan pembahasan setelah hasil terbit" :checked="$exam->show_review" />@endif</div>
        <div class="form-actions"><button class="btn primary">{{ $exam->exists ? 'Simpan perubahan' : 'Simpan, lalu pilih soal' }}</button></div>
    </form>@endif
</x-layouts.app>
