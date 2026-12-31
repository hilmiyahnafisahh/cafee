@php
    $s = \App\Models\Setting::query()->pluck('value', 'key');
    $name = $s['cafe_name'] ?? 'Giant Hope Coffee';
    $categories = \App\Models\Category::query()->orderBy('sort')
        ->with(['menus' => fn ($q) => $q->where('is_available', true)->orderBy('name')->with('recipes.ingredient')])->get();
    $rp = fn ($v) => 'Rp '.number_format($v, 0, ',', '.');
    $featured = $categories->first()?->menus->values() ?? collect();
    $featuredJson = $featured->map(fn ($m) => [
        'url' => route('shop', ['tambah' => $m->id]),
        'name' => $m->name,
        'desc' => $m->description,
        'price' => $rp($m->price),
        'ingredients' => $m->recipes->pluck('ingredient.name')->reject(fn ($n) => str_starts_with($n, 'Cup') || $n === 'Es Batu')->values(),
        'image' => $m->image ? asset('storage/'.$m->image) : null,
    ]);
    $first = $featuredJson->first();
    $hours = collect(preg_split('/\r\n|\n/', $s['opening_hours'] ?? ''))->filter();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $name }} — {{ $s['cafe_tagline'] ?? '' }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=fraunces:700,800|plus-jakarta-sans:400,600,700,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    <script src="{{ asset('js/effects.js') }}?v={{ filemtime(public_path('js/effects.js')) }}" defer></script>
</head>
<body>
    <header class="nav wrap">
        <a href="/" class="logo">
            <span class="logo__mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><path d="M6 2v2M10 2v2M14 2v2"/></svg></span>
            <span><strong>GIANT HOPE</strong><small>coffee</small></span>
        </a>
        <nav class="nav__links">
            <a href="#menu" class="is-active">menu kami</a>
            <a href="#kunjungi">jam buka</a>
            <a href="#kunjungi">lokasi</a>
        </nav>
        <div class="nav__actions">
            <a href="{{ route('shop') }}" class="chip chip--solid">pesan online</a>
            <a href="{{ route('login') }}" class="link-muted">masuk</a>
        </div>
    </header>

    <section class="hero wrap">
        <div class="hero__copy">
            <span class="eyebrow">{{ $s['cafe_tagline'] ?? 'Pengen ngopi? Kesini aja!' }} <span class="heart">♥</span></span>
            <h1 id="f-name">{{ $first['name'] ?? $name }}</h1>
            <p class="hero__desc" id="f-desc">{{ $first['desc'] ?? '' }}</p>
            <div class="ingredients">
                <span class="ingredients__label">Komposisi:</span>
                <div id="f-ingredients">
                    @foreach ($first['ingredients'] ?? [] as $ing)<span>{{ $ing }}</span>@endforeach
                </div>
            </div>
            <div class="hero__panel">
                <span class="hero__panel-label">harga</span>
                <strong id="f-price">{{ $first['price'] ?? '' }}</strong>
                <a href="{{ $first['url'] ?? route('shop') }}" id="f-order" class="btn-order">pesan sekarang — <span id="f-price2">{{ $first['price'] ?? '' }}</span></a>
            </div>
        </div>

        <div class="hero__visual">
            <div class="cup" aria-hidden="true">
                <img id="f-img" src="{{ $first['image'] ?? '' }}" alt="" @if (empty($first['image'])) hidden @endif>
                <div class="papercup" @if (! empty($first['image'])) hidden @endif>
                    <span class="papercup__lid"></span>
                    <span class="papercup__body"><span class="papercup__badge">GIANT<br>HOPE</span></span>
                </div>
            </div>
            <ul class="picker">
                @foreach ($featuredJson as $i => $m)
                    <li><button type="button" data-i="{{ $i }}" class="{{ $i === 0 ? 'is-active' : '' }}">{{ mb_strtolower($m['name']) }}</button></li>
                @endforeach
            </ul>
        </div>
    </section>

    <main id="menu" class="menu wrap">
        <div class="menu__head">
            <div>
                <span class="eyebrow">daftar menu</span>
                <h2>Pilih favoritmu</h2>
            </div>
            <div class="tabs">
                <button class="tab is-active" data-filter="all">Semua</button>
                @foreach ($categories as $category)
                    <button class="tab" data-filter="cat-{{ $category->id }}">{{ $category->name }}</button>
                @endforeach
            </div>
        </div>
        <div class="grid">
            @foreach ($categories as $category)
                @foreach ($category->menus as $menu)
                    <article class="card" data-tilt data-cat="cat-{{ $category->id }}">
                        <span class="card__cat">{{ $category->name }}</span>
                        <div class="card__img">
                            @if ($menu->image)
                                <img src="{{ asset('storage/'.$menu->image) }}" alt="{{ $menu->name }}" width="600" height="450" loading="lazy" decoding="async">
                            @else
                                <span class="mini-cup"><span></span></span>
                            @endif
                        </div>
                        <h3>{{ $menu->name }}</h3>
                        <div class="card__foot">
                            <strong>{{ $rp($menu->price) }}</strong>
                            <a href="{{ route('shop', ['tambah' => $menu->id]) }}" class="plus" title="Tambah {{ $menu->name }} ke keranjang" aria-label="Tambah {{ $menu->name }} ke keranjang">+</a>
                        </div>
                    </article>
                @endforeach
            @endforeach
        </div>
    </main>

    <section id="kunjungi" class="visit">
        <div class="wrap visit__grid">
            <div>
                <span class="eyebrow eyebrow--light">kunjungi kami</span>
                <h2>Ngopi santai<br>di Kudus.</h2>
                <p>{{ $s['cafe_address'] ?? '' }}</p>
                <div class="visit__actions">
                    @if (! empty($s['cafe_maps_url']))
                        <a href="{{ $s['cafe_maps_url'] }}" target="_blank" rel="noopener" class="btn-order">buka google maps</a>
                    @endif
                    @if (! empty($s['cafe_instagram']))
                        <a href="https://instagram.com/{{ ltrim($s['cafe_instagram'], '@') }}" target="_blank" rel="noopener" class="btn-ghost">{{ $s['cafe_instagram'] }}</a>
                    @endif
                </div>
            </div>
            <div class="hours">
                <h3>Jam operasional</h3>
                <ul>
                    @foreach ($hours as $line)
                        @php([$day, $time] = array_pad(explode(':', $line, 2), 2, ''))
                        <li class="{{ str_contains(strtolower($time), 'libur') ? 'is-off' : '' }}"><span>{{ trim($day) }}</span><strong>{{ trim($time) }}</strong></li>
                    @endforeach
                </ul>
            </div>
        </div>
        <p class="wrap copy">© {{ date('Y') }} {{ $name }} · GHC</p>
    </section>

    <script>
        const featured = @json($featuredJson);
        const $ = id => document.getElementById(id);
        document.querySelectorAll('.picker button').forEach(btn => btn.addEventListener('click', () => {
            const m = featured[btn.dataset.i];
            document.querySelectorAll('.picker button').forEach(b => b.classList.toggle('is-active', b === btn));
            const hero = document.querySelector('.hero');
            hero.classList.remove('swap'); void hero.offsetWidth; hero.classList.add('swap');
            $('f-name').textContent = m.name;
            $('f-desc').textContent = m.desc || '';
            $('f-price').textContent = m.price;
            $('f-price2').textContent = m.price;
            $('f-order').href = m.url;
            $('f-ingredients').innerHTML = m.ingredients.map(i => `<span>${i.replace(/</g, '&lt;')}</span>`).join('');
            $('f-img').hidden = !m.image;
            document.querySelector('.papercup').hidden = !!m.image;
            if (m.image) $('f-img').src = m.image;
        }));
        document.querySelectorAll('.tab').forEach(tab => tab.addEventListener('click', () => {
            document.querySelectorAll('.tab').forEach(t => t.classList.toggle('is-active', t === tab));
            document.querySelectorAll('.card').forEach(c => c.hidden = tab.dataset.filter !== 'all' && c.dataset.cat !== tab.dataset.filter);
        }));
    </script>
</body>
</html>
