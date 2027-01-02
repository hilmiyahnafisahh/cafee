<main class="shop wrap" x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-effect="document.body.classList.toggle('no-scroll', open)">
    <section class="shop__menu">
        <div class="shop__head">
            <h1>Mau ngopi apa hari ini?</h1>
            <input type="search" wire:model.live.debounce.300ms="search" class="input" placeholder="Cari menu" aria-label="Cari menu">
        </div>

        @if ($activeOrders)
            <a href="{{ route('orders.index') }}" class="note note--good"><span>{{ $activeOrders }} pesananmu sedang berjalan.</span><strong>Lihat status</strong></a>
        @endif

        <div class="tabs" role="group" aria-label="Kategori">
            <button class="tab" aria-pressed="{{ $category === 'all' ? 'true' : 'false' }}" wire:click="$set('category', 'all')">Semua</button>
            @foreach ($categories as $c)
                <button class="tab" aria-pressed="{{ $category === (string) $c->id ? 'true' : 'false' }}" wire:click="$set('category', '{{ $c->id }}')">{{ $c->name }}</button>
            @endforeach
        </div>

        <div wire:loading.class="is-loading" wire:target="search, category">
            @foreach ($categories as $c)
                @continue(! $menus->has($c->id))
                <section class="menu__group" wire:key="g-{{ $c->id }}">
                    <h2>{{ $c->name }}</h2>
                    <div class="grid">
                        @foreach ($menus[$c->id] as $menu)
                            <article class="card {{ isset($cart[$menu->id]) ? 'is-picked' : '' }}" wire:key="m-{{ $menu->id }}">
                                <div class="card__img">
                                    @if ($menu->image)
                                        <img src="{{ asset('storage/'.$menu->image) }}" alt="" width="600" height="450" loading="lazy" decoding="async">
                                    @else
                                        @include('partials.cup')
                                    @endif
                                </div>
                                <div class="card__body">
                                    <h3>{{ $menu->name }}</h3>
                                    <p class="card__desc">{{ $menu->description }}</p>
                                    <div class="card__foot">
                                        <span class="price">Rp {{ number_format($menu->price, 0, ',', '.') }}</span>
                                        @if (isset($cart[$menu->id]))
                                            <div class="stepper">
                                                <button wire:click="decrement({{ $menu->id }})" aria-label="Kurangi {{ $menu->name }}">−</button>
                                                <span>{{ $cart[$menu->id]['qty'] }}</span>
                                                <button wire:click="add({{ $menu->id }})" aria-label="Tambah {{ $menu->name }}">+</button>
                                            </div>
                                        @else
                                            <button class="btn btn--outline" wire:click="add({{ $menu->id }})" aria-label="Tambah {{ $menu->name }}">Tambah</button>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach

            @if ($menus->isEmpty())
                <div class="empty">
                    @include('partials.cup')
                    <p>{{ $search !== '' ? 'Tidak ada menu yang cocok dengan "'.$search.'".' : 'Belum ada menu di kategori ini.' }}</p>
                    <button class="btn btn--outline" wire:click="resetFilters">Tampilkan semua menu</button>
                </div>
            @endif
        </div>
    </section>

    <div class="cart__overlay" x-show="open" x-cloak x-transition.opacity x-on:click="open = false"></div>

    <aside class="cart" :class="open && 'is-open'" aria-labelledby="cart-title">
        <div class="cart__head">
            <h2 id="cart-title">Pesananmu</h2>
            <button type="button" class="btn btn--ghost cart__close" x-on:click="open = false">Tutup</button>
        </div>

        @if (! $count)
            <div class="empty">
                @include('partials.cup')
                <p>Keranjang masih kosong. Tekan Tambah pada menu yang kamu mau.</p>
            </div>
        @else
            <ul class="cart__items">
                @foreach ($cart as $id => $line)
                    @php($m = $cartMenus[$id] ?? null)
                    @continue(! $m)
                    <li wire:key="c-{{ $id }}">
                        <div class="cart__row">
                            <div>
                                <strong>{{ $m->name }}</strong>
                                <small>Rp {{ number_format($m->price, 0, ',', '.') }}</small>
                            </div>
                            <div class="stepper">
                                <button wire:click="decrement({{ $id }})" aria-label="Kurangi {{ $m->name }}">−</button>
                                <span>{{ $line['qty'] }}</span>
                                <button wire:click="add({{ $id }})" aria-label="Tambah {{ $m->name }}">+</button>
                            </div>
                        </div>
                        <input class="input" wire:model.blur="cart.{{ $id }}.notes" placeholder="Catatan, mis. less sugar" aria-label="Catatan untuk {{ $m->name }}" maxlength="100">
                    </li>
                @endforeach
            </ul>

            <span class="label" id="type-label">Makan di mana?</span>
            <div class="seg" role="radiogroup" aria-labelledby="type-label">
                <label><input type="radio" wire:model.live="type" name="type" value="take_away"> Bawa pulang</label>
                <label><input type="radio" wire:model.live="type" name="type" value="dine_in"> Makan di sini</label>
            </div>
            @if ($type === 'dine_in')
                <input class="input" wire:model="table_no" placeholder="Nomor meja" aria-label="Nomor meja" maxlength="10">
                @error('table_no') <p class="err" role="alert">{{ $message }}</p> @enderror
            @endif

            <span class="label" id="method-label">Bayar pakai</span>
            @if ($qrisEnabled)
                <div class="seg" role="radiogroup" aria-labelledby="method-label">
                    <label><input type="radio" wire:model.live="method" name="method" value="cash"> Tunai di kasir</label>
                    <label><input type="radio" wire:model.live="method" name="method" value="qris"> QRIS / e-wallet</label>
                </div>
            @else
                <p class="muted">Tunai di kasir. Sebutkan kode pesanan saat membayar.</p>
            @endif
            @error('method') <p class="err" role="alert">{{ $message }}</p> @enderror

            <textarea class="input" wire:model="notes" rows="2" placeholder="Catatan untuk barista (opsional)" aria-label="Catatan untuk barista" maxlength="255"></textarea>

            <div class="total"><span>Total</span><strong>Rp {{ number_format($total, 0, ',', '.') }}</strong></div>
            @error('cart') <p class="note note--bad" role="alert">{{ $message }}</p> @enderror
            <button class="btn btn--primary btn--block" wire:click="checkout" wire:loading.attr="disabled" wire:target="checkout">
                <span wire:loading.remove wire:target="checkout">{{ auth()->check() ? 'Pesan sekarang' : 'Masuk untuk memesan' }}</span>
                <span wire:loading wire:target="checkout">Memproses…</span>
            </button>
        @endif
    </aside>

    @if ($count)
        <button type="button" class="cartbar" x-on:click="open = true">
            <span>{{ $count }} item, Rp {{ number_format($total, 0, ',', '.') }}</span>
            <strong>Lihat keranjang</strong>
        </button>
    @endif
</main>
