@php
    $type = old('type', $question->type);
    $stored = $question->exists ? $question->options->values() : collect();
    $correct = old('correct', $stored->search(fn ($o) => $o->is_correct));
@endphp
<x-layouts.app :title="$question->exists ? 'Ubah soal' : 'Soal baru'">
    <header class="page-head"><a class="back" href="{{ route('teacher.questions.index', ['mapel' => $question->subject_id]) }}"><x-icon name="left" size="18" />Bank soal</a><h1>{{ $question->exists ? 'Ubah soal' : 'Soal baru' }}</h1></header>
    @if ($question->exists)<div class="note"><x-icon name="info" /><div>Perubahan hanya berlaku di bank soal. Ujian menyimpan salinannya sendiri; ambil versi baru dari halaman ujian bila ujian belum dimulai.</div></div>@endif
    <form method="post" action="{{ $question->exists ? route('teacher.questions.update', $question) : route('teacher.questions.store') }}" enctype="multipart/form-data" class="sheet pad stack">
        @csrf @if($question->exists) @method('put') @endif
        <div class="cols-3">
            <x-field name="subject_id" label="Mapel" :value="$question->subject_id" :options="$subjects->pluck('name', 'id')" required />
            <x-field name="type" label="Jenis" :value="$question->type" :options="\App\Models\Question::TYPES" data-toggle-type required />
            <x-field name="points" label="Poin" type="number" min="0.25" max="100" step="0.25" :value="$question->points" required />
        </div>
        <x-field name="topic" label="Topik (opsional)" :value="$question->topic" maxlength="80" />
        <x-field name="body" label="Pertanyaan" type="textarea" rows="5" :value="$question->body" required />
        <div class="stack-s">
            @if ($question->image_path)<div class="stack-s"><img src="{{ route('teacher.questions.image', $question) }}" alt="Gambar soal saat ini" width="280"><x-check name="remove_image" label="Hapus gambar" /></div>@endif
            <x-field name="image" label="{{ $question->image_path ? 'Ganti gambar' : 'Gambar (opsional)' }}" type="file" accept=".jpg,.jpeg,.png" :hint="'JPG atau PNG, maksimal '.min(4, $maxMb).' MB.'" />
        </div>
        <fieldset class="stack-s" data-type-block="pilihan" @if($type !== 'pilihan') hidden disabled @endif>
            <legend class="label">Pilihan jawaban</legend>
            <p class="muted small">Pilih lingkaran di sebelah jawaban yang benar. Kosongkan baris yang tidak dipakai.</p>
            @for ($i = 0; $i < 5; $i++)
                <div class="option"><label><input type="radio" name="correct" value="{{ $i }}" @checked($correct !== false && $correct !== null && (int) $correct === $i)><span class="bubble" aria-hidden="true">{{ chr(65 + $i) }}</span><span class="sr">{{ chr(65 + $i) }} adalah jawaban benar</span></label>
                <input class="input" name="options[{{ $i }}]" value="{{ old("options.$i", $stored->get($i)?->body) }}" aria-label="Pilihan {{ chr(65 + $i) }}" maxlength="2000"></div>
            @endfor
        </fieldset>
        <x-field name="explanation" label="Pembahasan (opsional)" type="textarea" rows="3" :value="$question->explanation" hint="Hanya tampil ke siswa jika ujian mengizinkan pembahasan setelah hasil terbit." />
        <div class="form-actions"><button class="btn primary">Simpan soal</button>@unless($question->exists)<button class="btn" name="another" value="1">Simpan, buat lagi</button>@endunless</div>
    </form>
</x-layouts.app>
