<x-layouts.app title="Pengaturan">
    <header class="page-head"><h1>Pengaturan sekolah</h1></header>
    <form method="post" action="{{ route('admin.settings.save') }}" class="stack-l">@csrf @method('put')
        <section class="sheet pad stack"><h2>Identitas</h2><x-field name="school_name" label="Nama sekolah" :value="$s['school_name']" maxlength="120" required /></section>
        <section class="sheet pad stack"><h2>Absensi</h2><div class="pair">
            <x-field name="attendance_late_minutes" label="Batas hadir bawaan (menit)" type="number" min="0" max="240" :value="$s['attendance_late_minutes']" hint="Guru bisa mengubahnya per sesi." required />
            <x-field name="attendance_duration_minutes" label="Durasi sesi bawaan (menit)" type="number" min="1" max="480" :value="$s['attendance_duration_minutes']" required />
            <x-field name="attendance_qr_seconds" label="QR berganti setiap (detik)" type="number" min="10" max="120" :value="$s['attendance_qr_seconds']" hint="Makin pendek makin sulit dibagikan, tetapi ponsel lambat perlu waktu memindai." required />
            <x-field name="attendance_code_attempts" label="Batas salah kode" type="number" min="3" max="20" :value="$s['attendance_code_attempts']" required />
            <x-field name="attendance_code_lock_minutes" label="Kunci setelah batas salah kode (menit)" type="number" min="1" max="60" :value="$s['attendance_code_lock_minutes']" required /></div></section>
        <section class="sheet pad stack"><h2>Unggahan</h2><div class="pair">
            <x-field name="upload_max_mb" label="Ukuran maksimal per berkas (MB)" type="number" min="1" max="100" :value="$s['upload_max_mb']" required />
            <x-field name="upload_types" label="Jenis berkas" :value="str_replace(',', ', ', $s['upload_types'])" hint="Pisahkan dengan koma. Berkas program dan HTML selalu ditolak." required /></div>
            @if ($serverMb < (int) $s['upload_max_mb'])<div class="note warn"><x-icon name="alert" /><div>Server PHP saat ini hanya menerima {{ $serverMb }} MB, jadi batas itu yang berlaku. Naikkan upload_max_filesize dan post_max_size di php.ini.</div></div>@endif</section>
        <section class="sheet pad stack"><h2>Ujian</h2>
            <x-field name="exam_autosave_seconds" label="Simpan jawaban berkala setiap (detik)" type="number" min="5" max="60" :value="$s['exam_autosave_seconds']" class="narrow" hint="Selain itu, jawaban juga dikirim setiap kali berubah." required />
            <div><x-check name="exam_review_allowed" label="Guru boleh menampilkan kunci dan pembahasan setelah hasil terbit" :checked="(bool) $s['exam_review_allowed']" /><x-check name="exam_require_period" label="Ujian wajib berada dalam periode ujian" :checked="(bool) $s['exam_require_period']" /></div></section>
        <div class="form-actions"><button class="btn primary">Simpan pengaturan</button></div>
    </form>
</x-layouts.app>
