<x-layouts.guest title="Masuk">
    <div class="stack-s">
        <h1>Masuk ke {{ config('app.name') }}</h1>
        <p class="muted">{{ $schoolName }}</p>
    </div>
    <form method="post" action="{{ route('login') }}" class="stack">
        @csrf
        <x-field name="username" label="Username atau email" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus data-name-source />
        <x-field name="password" label="Kata sandi" type="password" autocomplete="current-password" required />
        <x-check name="remember" label="Tetap masuk di perangkat ini" hint="Jangan centang di perangkat milik sekolah atau warnet." />
        <button class="btn primary block">Masuk</button>
    </form>
    @if (config('educlass.demo_login'))
        <form method="post" action="{{ route('login') }}" class="demo-login" aria-labelledby="demo-judul">
            @csrf
            <input type="hidden" name="password" value="{{ \Database\Seeders\DemoSeeder::PASSWORD }}">
            <h2 id="demo-judul">Coba akun demo</h2>
            <p class="muted small">Klik salah satu peran untuk langsung masuk.</p>
            <div class="demo-roles">
                @foreach (\Database\Seeders\DemoSeeder::ACCOUNTS as $username => [$role, $icon])
                    <button class="btn" name="username" value="{{ $username }}"><x-icon :name="$icon" /> {{ $role }}</button>
                @endforeach
            </div>
        </form>
    @endif
    <p><a href="{{ route('password.request') }}">Lupa kata sandi?</a></p>
    <p class="muted small">Akun dibuat oleh admin sekolah. Belum punya? Hubungi tata usaha.</p>
</x-layouts.guest>
