<x-layouts.app title="Profil">
    <header class="page-head"><h1>{{ $user->name }}</h1><p class="muted">{{ \App\Models\User::ROLES[$user->role] }}</p></header>
    <div class="cols-2">
        <section class="stack">
            <dl class="sheet lines">
                <div class="line"><dt class="muted">Username</dt><dd class="strong">{{ $user->username }}</dd></div>
                @if ($user->student)
                    <div class="line"><dt class="muted">NIS</dt><dd class="strong num">{{ $user->student->nis }}</dd></div>
                    <div class="line"><dt class="muted">Kelas</dt><dd class="strong">{{ $user->student->currentClassroom()?->name ?? 'Belum ada kelas' }}</dd></div>
                @elseif ($user->teacher?->nip)
                    <div class="line"><dt class="muted">NIP</dt><dd class="strong num">{{ $user->teacher->nip }}</dd></div>
                @endif
            </dl>
            <p class="muted small">Nama, username, dan nomor induk hanya bisa diubah admin sekolah.</p>
            <div class="row">
                <a class="btn" href="{{ route('password.change') }}"><x-icon name="key" size="18" />Ganti kata sandi</a>
                <x-action :to="route('logout')" icon="logout">Keluar</x-action>
            </div>
        </section>
        <section class="sheet pad stack">
            <div class="stack-s"><h2>Email pemulihan</h2><p class="muted small">Dipakai hanya untuk mengirim tautan saat kamu lupa kata sandi.</p></div>
            <form method="post" action="{{ route('profile.save') }}" class="stack">
                @csrf @method('put')
                <x-field name="email" label="Email" type="email" :value="$user->email" autocomplete="email" />
                <x-field name="current_password" label="Kata sandi sekarang" type="password" autocomplete="current-password" required />
                <div><button class="btn primary">Simpan email</button></div>
            </form>
        </section>
    </div>
</x-layouts.app>
