<x-layouts.app :title="$material->exists ? 'Ubah materi' : 'Tambah materi'">
    <header class="page-head"><a class="back" href="{{ route('teacher.courses.show', [$course, 'tab' => 'materi']) }}"><x-icon name="left" size="18" />{{ $course->label }}</a><h1>{{ $material->exists ? 'Ubah materi' : 'Tambah materi' }}</h1></header>
    <form method="post" action="{{ $material->exists ? route('teacher.materials.update', $material) : route('teacher.materials.store', $course) }}" enctype="multipart/form-data" class="sheet pad stack" data-upload>
        @csrf @if($material->exists) @method('put') @endif
        <x-field name="title" label="Judul" :value="$material->title" maxlength="200" required />
        <x-field name="body" label="Isi atau ringkasan" type="textarea" rows="8" :value="$material->body" />
        <x-field name="link" label="Tautan (opsional)" type="url" :value="$material->link" placeholder="https://" />
        @if ($material->exists)<x-files :items="$material->attachments" removable />@endif
        <x-upload :max-mb="$maxMb" :types="$types" label="Tambah berkas" />
        <x-check name="publish" label="Terbitkan ke siswa" hint="Tanpa centang, materi disimpan sebagai draf dan hanya terlihat olehmu." :checked="$material->published_at !== null" />
        <div class="stack-s" data-progress hidden><div class="meter"><i></i></div><p class="small" data-progress-text role="status">Mengunggah…</p></div>
        <div class="form-actions"><button class="btn primary">Simpan materi</button></div>
    </form>
    @if ($material->exists)<x-action :to="route('teacher.materials.destroy', $material)" method="delete" confirm="Hapus materi ini beserta berkasnya? Tidak bisa dikembalikan." kind="danger small" icon="trash">Hapus materi</x-action>@endif
</x-layouts.app>
