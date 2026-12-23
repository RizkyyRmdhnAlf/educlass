@props(['code', 'title', 'detail'])
<x-layouts.base :title="$title">
    <main class="login-form">
        <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
        <div class="stack-s"><h1>{{ $title }}</h1><p>{{ $detail }}</p></div>
        <div class="row"><a class="btn primary" href="/">Ke beranda</a><button type="button" class="btn" data-back>Kembali</button></div>
        <p class="muted small">Kode {{ $code }}, {{ now()->format('H.i') }}</p>
    </main>
</x-layouts.base>
