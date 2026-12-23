<x-layouts.app title="Impor akun">
    <header class="page-head"><a class="back" href="{{ route('admin.users.index') }}"><x-icon name="left" size="18" />Pengguna</a><h1>Impor akun dari CSV</h1></header>
    @if ($errs = session('import_errors'))<section class="sheet pad stack"><h2>Perbaiki baris berikut</h2><ul class="stack-s">@foreach ($errs as $e)<li>{{ $e }}</li>@endforeach</ul></section>@endif
    <div class="cols-2">
        <form method="post" action="{{ route('admin.users.import.store') }}" enctype="multipart/form-data" class="sheet pad stack" data-download>@csrf
            <x-field name="file" label="Berkas CSV" type="file" accept=".csv,.txt" hint="Maksimal 1.000 akun. Semua baris diperiksa dulu; jika ada yang salah, tidak ada akun yang dibuat." required />
            <div><button class="btn primary"><x-icon name="upload" size="18" />Impor akun</button></div>
            <p class="muted small">Setelah berhasil, browser mengunduh daftar kata sandi sementara. Simpan baik-baik karena tidak bisa diunduh ulang.</p>
        </form>
        <section class="sheet pad stack"><h2>Susunan kolom</h2>
            <div class="scroll" tabindex="0" role="region" aria-label="Tabel, bisa digeser ke samping"><table><thead><tr><th>Kolom</th><th>Isi</th></tr></thead><tbody><tr><td class="strong">peran</td><td>siswa atau guru</td></tr><tr><td class="strong">nama</td><td>Nama lengkap</td></tr><tr><td class="strong">username</td><td>Huruf kecil tanpa spasi</td></tr><tr><td class="strong">nomor_induk</td><td>NIS untuk siswa, NIP untuk guru (boleh kosong)</td></tr><tr><td class="strong">email</td><td>Opsional</td></tr><tr><td class="strong">kelas</td><td>Opsional, contoh: {{ $classes->first()?->name ?? 'X-1' }}</td></tr></tbody></table></div>
            <p><a href="{{ route('admin.users.template') }}">Unduh contoh CSV</a></p></section>
    </div>
</x-layouts.app>
