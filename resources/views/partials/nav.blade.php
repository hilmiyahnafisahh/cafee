<header class="nav wrap">
    <a href="/" class="logo">
        <span class="logo__mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><path d="M6 2v2M10 2v2M14 2v2"/></svg></span>
        <span><strong>KOPI SENJA</strong><small>coffee</small></span>
    </a>
    <nav class="nav__links">
        <a href="{{ route('shop') }}" @class(['is-active' => request()->routeIs('shop')])>pesan</a>
        @auth
            @if (auth()->user()->isCustomer())
                <a href="{{ route('orders.index') }}" @class(['is-active' => request()->routeIs('orders.*')])>pesanan saya</a>
            @endif
        @endauth
        <a href="{{ url('/#kunjungi') }}">jam buka</a>
    </nav>
    <div class="nav__actions">
        @auth
            @if (! auth()->user()->isCustomer())
                <a href="{{ \App\Http\Controllers\Auth\AuthController::homeFor(auth()->user()) }}" class="chip">ke panel</a>
            @else
                <a href="{{ route('orders.index') }}" class="link-muted nav__mobile">pesanan</a>
            @endif
            <span class="nav__user">Hai, {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}</span>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="chip">keluar</button></form>
        @else
            <a href="{{ route('login') }}" class="link-muted">masuk</a>
            <a href="{{ route('register') }}" class="chip chip--solid">daftar</a>
        @endauth
    </div>
</header>
