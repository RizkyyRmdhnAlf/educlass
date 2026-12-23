@props(['title' => null, 'bodyClass' => null, 'scripts' => []])
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4a5461">
    <title>{{ $title ? $title.' | ' : '' }}{{ config('app.name') }}</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icons/icon-180.png">
    <link rel="stylesheet" href="{{ aset('css/app.css') }}">
    <script src="{{ aset('js/app.js') }}" defer></script>
    @foreach ($scripts as $script)
        <script src="{{ aset($script) }}" defer></script>
    @endforeach
</head>
<body class="{{ $bodyClass }}">
{{ $slot }}
</body>
</html>
