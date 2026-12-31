<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Pesan' }} · Giant Hope Coffee</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=fraunces:700,800|plus-jakarta-sans:400,600,700,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    <script src="{{ asset('js/effects.js') }}?v={{ filemtime(public_path('js/effects.js')) }}" defer></script>
</head>
<body class="app">
    @include('partials.nav')

    @if (session('status'))
        <div class="wrap"><div class="alert">{{ session('status') }}</div></div>
    @endif

    {{ $slot }}

    <div x-data="{ show: false, msg: '' }"
         x-on:toast.window="msg = $event.detail.message; show = true; clearTimeout(window.__t); window.__t = setTimeout(() => show = false, 2200)"
         x-show="show" x-transition class="toast" style="display:none" x-text="msg"></div>
</body>
</html>
