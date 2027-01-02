@php
    $s = \App\Models\Setting::query()->pluck('value', 'key');
    $name = $s['cafe_name'] ?? 'Kopi Senja';
    $tagline = ($s['cafe_tagline'] ?? '') ?: 'Pengen ngopi? Kesini aja!';
    $categories = \App\Models\Category::query()->orderBy('sort')
        ->with(['menus' => fn ($q) => $q->where('is_available', true)->orderBy('name')->with('recipes.ingredient')])->get()
        ->filter(fn ($c) => $c->menus->isNotEmpty());
    $rp = fn ($v) => 'Rp '.number_format($v, 0, ',', '.');
    $featured = ($categories->first()?->menus->values() ?? collect())->map(fn ($m) => [
        'url' => route('shop', ['tambah' => $m->id]),
        'name' => $m->name,
        'desc' => $m->description,
        'price' => $rp($m->price),
        'ingredients' => $m->recipes->pluck('ingredient.name')->reject(fn ($n) => str_starts_with($n, 'Cup') || $n === 'Es Batu')->join(', ', ' dan '),
        'image' => $m->image ? asset('storage/'.$m->image) : null,
    ]);
    $first = $featured->first();
    $hours = collect(preg_split('/\r\n|\n/', $s['opening_hours'] ?? ''))->filter();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <title>{{ $name }} | {{ $tagline }}</title>
    @include('partials.head')
</head>
<body>
    <div class="sky">
        @include('partials.nav')

        <section class="hero wrap">
            <div class="hero__copy">
                <h1>{{ $tagline }}</h1>
                @if ($first)
                    <div class="hero__pick" aria-live="polite">
                        <h2 class="hero__name" id="f-name">{{ $first['name'] }}</h2>
                        <p id="f-desc">{{ $first['desc'] }}</p>
                        <p id="f-ingredients">{{ $first['ingredients'] ? 'Dibuat dari '.$first['ingredients'].'.' : '' }}</p>
                        <div class="hero__buy">
                            <strong id="f-price">{{ $first['price'] }}</strong>
                            <a href="{{ $first['url'] }}" id="f-order" class="btn btn--sun">Pesan sekarang</a>
                        </div>
                    </div>
                @endif
            </div>
            <div class="hero__visual">
                <div class="sun" aria-hidden="true">
                    <img id="f-img" src="{{ $first['image'] ?? '' }}" alt="" @if (empty($first['image'])) hidden @endif>
                    <span id="f-cup" @if (! empty($first['image'])) hidden @endif>@include('partials.cup')</span>
                </div>
            </div>
        </section>

        <div class="ground">
            <div class="picker wrap" role="group" aria-label="Pilih menu untuk ditampilkan">
                @foreach ($featured as $i => $m)
                    <button type="button" data-i="{{ $i }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}">{{ $m['name'] }}</button>
                @endforeach
            </div>
        </div>
    </div>

    <main id="menu" class="menu wrap">
        <div class="menu__head">
            <h2 class="menu__title">Menu</h2>
            <div class="tabs" role="group" aria-label="Kategori">
                <button type="button" class="tab" data-filter="all" aria-pressed="true">Semua</button>
                @foreach ($categories as $category)
                    <button type="button" class="tab" data-filter="{{ $category->id }}" aria-pressed="false">{{ $category->name }}</button>
                @endforeach
            </div>
        </div>
        @foreach ($categories as $category)
            <section class="menu__group" data-cat="{{ $category->id }}">
                <h3 class="menu__cat">{{ $category->name }}</h3>
                <div class="grid">
                    @foreach ($category->menus as $menu)
                        <article class="card">
                            <div class="card__img">
                                @if ($menu->image)
                                    <img src="{{ asset('storage/'.$menu->image) }}" alt="" width="600" height="450" loading="lazy" decoding="async">
                                @else
                                    @include('partials.cup')
                                @endif
                            </div>
                            <div class="card__body">
                                <h4>{{ $menu->name }}</h4>
                                <div class="card__foot">
                                    <span class="price">{{ $rp($menu->price) }}</span>
                                    <a href="{{ route('shop', ['tambah' => $menu->id]) }}" class="btn btn--outline" aria-label="Pesan {{ $menu->name }}">Pesan</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    </main>

    <section id="kunjungi" class="visit">
        <div class="wrap visit__grid">
            <div>
                <h2>Mampir ke {{ $name }}</h2>
                <p>{{ $s['cafe_address'] ?? '' }}</p>
                <div class="visit__actions">
                    @if (! empty($s['cafe_maps_url']))
                        <a href="{{ $s['cafe_maps_url'] }}" target="_blank" rel="noopener" class="btn btn--sun">Buka Google Maps</a>
                    @endif
                    @if (! empty($s['cafe_instagram']))
                        <a href="https://instagram.com/{{ ltrim($s['cafe_instagram'], '@') }}" target="_blank" rel="noopener" class="btn btn--outline">Instagram {{ $s['cafe_instagram'] }}</a>
                    @endif
                </div>
            </div>
            <div class="hours">
                <h3>Jam buka</h3>
                <ul>
                    @foreach ($hours as $line)
                        @php([$day, $time] = array_pad(explode(':', $line, 2), 2, ''))
                        <li class="{{ str_contains(strtolower($time), 'libur') ? 'is-off' : '' }}"><span>{{ trim($day) }}</span><strong>{{ trim($time) }}</strong></li>
                    @endforeach
                </ul>
            </div>
        </div>
        <p class="wrap copy">© {{ date('Y') }} {{ $name }}</p>
    </section>

    <script>
        const featured = @json($featured);
        const $ = id => document.getElementById(id);
        const press = (buttons, active) => buttons.forEach(b => b.setAttribute('aria-pressed', b === active));

        const picks = document.querySelectorAll('.picker button');
        picks.forEach(btn => btn.addEventListener('click', () => {
            const m = featured[btn.dataset.i];
            press(picks, btn);
            const hero = document.querySelector('.hero');
            hero.classList.remove('swap'); void hero.offsetWidth; hero.classList.add('swap');
            $('f-name').textContent = m.name;
            $('f-desc').textContent = m.desc || '';
            $('f-ingredients').textContent = m.ingredients ? `Dibuat dari ${m.ingredients}.` : '';
            $('f-price').textContent = m.price;
            $('f-order').href = m.url;
            $('f-img').hidden = !m.image;
            $('f-cup').hidden = !!m.image;
            if (m.image) $('f-img').src = m.image;
        }));

        const tabs = document.querySelectorAll('.tab');
        tabs.forEach(tab => tab.addEventListener('click', () => {
            press(tabs, tab);
            document.querySelectorAll('[data-cat]').forEach(g => g.hidden = ! ['all', g.dataset.cat].includes(tab.dataset.filter));
        }));
    </script>
</body>
</html>
