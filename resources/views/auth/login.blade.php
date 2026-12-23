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
    <p><a href="{{ route('password.request') }}">Lupa kata sandi?</a></p>
    <p class="muted small">Akun dibuat oleh admin sekolah. Belum punya? Hubungi tata usaha.</p>
</x-layouts.guest>
