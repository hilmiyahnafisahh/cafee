<!DOCTYPE html>
<html lang="id">
<head>
    <title>@yield('title') | Kopi Senja</title>
    @include('partials.head')
</head>
<body class="auth">
    <div class="auth__art">
        <a href="/" class="logo"><span class="logo__mark">@include('partials.cup')</span>Kopi Senja</a>
        <div>
            <h2>Pengen ngopi?<br>Kesini aja!</h2>
            <p>Pesan dari HP, bayar di kasir atau QRIS, tinggal ambil.</p>
        </div>
    </div>
    <main class="auth__form">
        <div class="auth__card">
            @if (session('status'))<div class="note note--good" role="status">{{ session('status') }}</div>@endif
            @yield('content')
        </div>
    </main>
</body>
</html>
