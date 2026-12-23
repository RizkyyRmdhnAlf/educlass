@props(['title'])
<x-layouts.base :title="$title">
    <div class="login">
        <main class="login-form">
            <x-flash />
            {{ $slot }}
        </main>
        <div class="login-foot" aria-hidden="true"><div class="name-grid" data-name-grid="{{ strtoupper(preg_replace('/[^A-Za-z]/', '', config('app.name'))) }}"></div></div>
    </div>
</x-layouts.base>
