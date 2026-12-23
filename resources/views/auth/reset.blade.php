<x-layouts.guest title="Atur kata sandi baru">
    <h1>Atur kata sandi baru</h1>
    <form method="post" action="{{ route('password.store') }}" class="stack">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" label="Email" type="email" :value="$email" autocomplete="username" required />
        <x-field name="password" label="Kata sandi baru" type="password" autocomplete="new-password" hint="Minimal 8 karakter, ada huruf dan angka." required />
        <x-field name="password_confirmation" label="Ulangi kata sandi baru" type="password" autocomplete="new-password" required />
        <button class="btn primary block">Simpan kata sandi</button>
    </form>
</x-layouts.guest>
