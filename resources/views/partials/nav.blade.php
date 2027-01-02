<header class="nav wrap">
    <a href="/" class="logo"><span class="logo__mark">@include('partials.cup')</span>Kopi Senja</a>
    <nav class="nav__links" aria-label="Utama">
        <a href="{{ route('shop') }}" @if (request()->routeIs('shop')) aria-current="page" @endif>Pesan</a>
        @if (auth()->user()?->isCustomer())
            <a href="{{ route('orders.index') }}" @if (request()->routeIs('orders.*')) aria-current="page" @endif>Pesanan saya</a>
        @endif
        <a href="{{ url('/#kunjungi') }}">Jam buka</a>
    </nav>
    <div class="nav__actions">
        @auth
            <span class="nav__user">Hai, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</span>
            @if (auth()->user()->isCustomer())
                <a href="{{ route('orders.index') }}" class="btn btn--ghost nav__mobile">Pesanan</a>
            @else
                <a href="{{ \App\Http\Controllers\Auth\AuthController::homeFor(auth()->user()) }}" class="btn btn--ghost">Buka panel</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn--outline">Keluar</button></form>
        @else
            <a href="{{ route('login') }}" class="btn btn--ghost">Masuk</a>
            <a href="{{ route('register') }}" class="btn btn--outline">Daftar</a>
        @endauth
    </div>
</header>
