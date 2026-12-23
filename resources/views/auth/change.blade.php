<x-layouts.guest title="Ganti kata sandi">
    <div class="stack-s">
        <h1>{{ $forced ? 'Buat kata sandimu sendiri' : 'Ganti kata sandi' }}</h1>
        @if ($forced)<p class="muted">Kata sandi dari admin hanya sementara. Ganti dulu sebelum memakai {{ config('app.name') }}.</p>@endif
    </div>
    <form method="post" action="{{ route('password.change.save') }}" class="stack">
        @csrf
        <input type="text" name="username" value="{{ auth()->user()->username }}" autocomplete="username" hidden>
        <x-field name="current_password" :label="$forced ? 'Kata sandi sementara' : 'Kata sandi sekarang'" type="password" autocomplete="current-password" required autofocus />
        <x-field name="password" label="Kata sandi baru" type="password" autocomplete="new-password" hint="Minimal 8 karakter, ada huruf dan angka." required />
        <x-field name="password_confirmation" label="Ulangi kata sandi baru" type="password" autocomplete="new-password" required />
        <button class="btn primary block">Simpan kata sandi</button>
    </form>
    <div class="row between">
        @unless ($forced)<a href="{{ route('profile') }}">Batal</a>@endunless
        <x-action :to="route('logout')" kind="link">Keluar</x-action>
    </div>
</x-layouts.guest>
