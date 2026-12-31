<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Giant Hope Coffee</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=fraunces:700,800|plus-jakarta-sans:400,600,700,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
</head>
<body class="auth">
    <div class="auth__art">
        <a href="/" class="logo logo--light">
            <span class="logo__mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><path d="M6 2v2M10 2v2M14 2v2"/></svg></span>
            <span><strong>GIANT HOPE</strong><small>coffee</small></span>
        </a>
        <h2>Pengen ngopi?<br><em>Kesini aja!</em></h2>
        <p>Pesan dari HP, bayar di kasir atau QRIS, tinggal ambil.</p>
    </div>
    <main class="auth__form">
        <div class="auth__card">
            @if (session('status'))<div class="alert">{{ session('status') }}</div>@endif
            @yield('content')
        </div>
    </main>
</body>
</html>
