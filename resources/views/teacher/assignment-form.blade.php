<x-layouts.app :title="$assignment->exists ? 'Ubah tugas' : 'Buat tugas'">
    <header class="page-head"><a class="back" href="{{ $assignment->exists ? route('teacher.assignments.show', $assignment) : route('teacher.courses.show', [$course, 'tab' => 'tugas']) }}"><x-icon name="left" size="18" />{{ $assignment->exists ? $assignment->title : $course->label }}</a><h1>{{ $assignment->exists ? 'Ubah tugas' : 'Buat tugas' }}</h1></header>
    <form method="post" action="{{ $assignment->exists ? route('teacher.assignments.update', $assignment) : route('teacher.assignments.store', $course) }}" enctype="multipart/form-data" class="sheet pad stack" data-upload>
        @csrf @if($assignment->exists) @method('put') @endif
        <x-field name="title" label="Judul" :value="$assignment->title" maxlength="200" required />
        <x-field name="instructions" label="Instruksi" type="textarea" rows="8" :value="$assignment->instructions" required />
        <div class="pair">
            <x-field name="due_at" label="Tenggat" type="datetime-local" :value="input_waktu($assignment->due_at)" hint="Kosongkan jika tanpa tenggat. Memakai waktu server." />
            <x-field name="weight" label="Bobot" type="number" min="1" max="100" :value="$assignment->weight" hint="Dipakai untuk rata-rata tugas. Bobot 2 dihitung dua kali bobot 1." required />
        </div>
        @if ($assignment->exists)<x-files :items="$assignment->attachments" removable />@endif
        <x-upload :max-mb="$maxMb" :types="$types" label="Lampiran" />
        <div><x-check name="allow_resubmit" label="Siswa boleh mengirim ulang" hint="Setiap kiriman disimpan sebagai versi baru." :checked="$assignment->allow_resubmit" />
        <x-check name="allow_late" label="Terima pengumpulan setelah tenggat" hint="Kiriman ditandai terlambat." :checked="$assignment->allow_late" />
        <x-check name="publish" label="Terbitkan ke siswa" hint="Siswa mendapat notifikasi saat tugas pertama kali terbit." :checked="$assignment->published_at !== null" /></div>
        <div class="stack-s" data-progress hidden><div class="meter"><i></i></div><p class="small" data-progress-text role="status">Mengunggah…</p></div>
        <div class="form-actions"><button class="btn primary">Simpan tugas</button></div>
    </form>
    @if ($assignment->exists)<x-action :to="route('teacher.assignments.destroy', $assignment)" method="delete" confirm="Hapus tugas ini?" kind="danger small" icon="trash">Hapus tugas</x-action>@endif
</x-layouts.app>
