<x-layouts.app :title="$user->exists ? $user->name : 'Tambah akun'">
    <header class="page-head"><a class="back" href="{{ route('admin.users.index') }}"><x-icon name="left" size="18" />Pengguna</a><h1>{{ $user->exists ? $user->name : 'Tambah akun' }}</h1>@if($user->exists)<p class="muted">{{ \App\Models\User::ROLES[$user->role] }}, dibuat {{ tgl($user->created_at) }}</p>@endif</header>
    @if ($c = session('credential'))
        <div class="credential"><strong>Catat sekarang. Kata sandi ini tidak bisa ditampilkan lagi.</strong><div>Username: <code>{{ $c['username'] }}</code></div><div>Kata sandi sementara: <code>{{ $c['password'] }}</code></div><span class="muted small">Pemilik akun wajib menggantinya saat pertama masuk.</span></div>
    @endif
    <div class="with-aside">
        <form method="post" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="sheet pad stack">
            @csrf @if($user->exists) @method('put') @else<x-field name="role" label="Peran" :value="$user->role" :options="\App\Models\User::ROLES" data-toggle-type required />@endif
            @php $role = $user->exists ? $user->role : old('role', $user->role); @endphp
            <x-field name="name" label="Nama lengkap" :value="$user->name" maxlength="150" required />
            <x-field name="username" label="Username" :value="$user->username" hint="Huruf kecil, angka, titik, garis bawah, atau tanda hubung." maxlength="60" autocapitalize="none" required />
            <x-field name="email" label="Email (opsional)" type="email" :value="$user->email" hint="Diperlukan agar pemilik akun bisa mengatur ulang kata sandi sendiri." />
            <fieldset class="pair" data-type-block="student" @if($role !== 'student') hidden disabled @endif>
                <x-field name="nis" label="NIS" :value="$user->student?->nis" maxlength="30" required />
                <x-field name="class_id" label="Kelas semester ini" :value="$user->student?->classrooms->whereIn('id', $classes->pluck('id'))->first()?->id" :options="$classes->pluck('name', 'id')"><option value="">Belum ditentukan</option></x-field>
            </fieldset>
            <fieldset data-type-block="teacher" @if($role !== 'teacher') hidden disabled @endif><x-field name="nip" label="NIP (opsional)" :value="$user->teacher?->nip" maxlength="30" /></fieldset>
            @if ($user->exists)<x-check name="is_active" label="Akun aktif" hint="Akun nonaktif langsung keluar dari semua perangkat. Datanya tetap tersimpan." :checked="$user->is_active" />@endif
            <div class="form-actions"><button class="btn primary">{{ $user->exists ? 'Simpan perubahan' : 'Buat akun' }}</button></div>
        </form>
        @if ($user->exists)<aside class="sheet pad stack"><h2>Kata sandi</h2><p class="muted small">Buat kata sandi sementara jika pemilik akun lupa. Kata sandi lama langsung tidak berlaku.</p><x-action :to="route('admin.users.reset', $user)" icon="key" confirm="Buat kata sandi sementara untuk {{ $user->name }}? Akun ini akan keluar dari semua perangkat.">Reset kata sandi</x-action></aside>@endif
    </div>
</x-layouts.app>
