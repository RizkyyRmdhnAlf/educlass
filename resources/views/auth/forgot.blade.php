<x-layouts.guest title="Lupa kata sandi">
    <a class="back" href="{{ route('login') }}"><x-icon name="left" size="18" />Kembali ke halaman masuk</a>
    <div class="stack-s"><h1>Lupa kata sandi</h1><p class="muted">Tulis email yang terdaftar di profilmu. Kami kirim tautan untuk membuat kata sandi baru.</p></div>
    <form method="post" action="{{ route('password.email') }}" class="stack">
        @csrf
        <x-field name="email" label="Email" type="email" autocomplete="email" required autofocus />
        <button class="btn primary block">Kirim tautan</button>
    </form>
    <p class="muted small">Belum mendaftarkan email? Minta admin atau wali kelas mereset kata sandimu.</p>
</x-layouts.guest>
