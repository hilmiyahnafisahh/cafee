<div class="shop wrap">
    <section class="shop__menu">
        <div class="shop__head">
            <div>
                <span class="eyebrow">pesan online</span>
                <h1 class="h1-sm">Mau ngopi apa hari ini?</h1>
            </div>
            <input type="search" wire:model.live.debounce.300ms="search" class="input search" placeholder="Cari menu…" aria-label="Cari menu">
        </div>

        @if ($activeOrders)
            <a href="{{ route('orders.index') }}" class="banner">Kamu punya {{ $activeOrders }} pesanan yang sedang berjalan → lihat status</a>
        @endif

        <div class="tabs tabs--scroll">
            <button class="tab {{ $category === 'all' ? 'is-active' : '' }}" wire:click="$set('category', 'all')">Semua</button>
            @foreach ($categories as $c)
                <button class="tab {{ (string) $category === (string) $c->id ? 'is-active' : '' }}" wire:click="$set('category', '{{ $c->id }}')">{{ $c->name }}</button>
            @endforeach
        </div>

        <div class="grid grid--shop">
            @forelse ($menus as $menu)
                <article class="card card--shop" wire:key="m-{{ $menu->id }}">
                    <span class="card__cat">{{ $menu->category->name }}</span>
                    <div class="card__img">
                        @if ($menu->image)
                            <img src="{{ asset('storage/'.$menu->image) }}" alt="{{ $menu->name }}" width="600" height="450" loading="lazy" decoding="async">
                        @else
                            <span class="mini-cup"><span></span></span>
                        @endif
                    </div>
                    <h3>{{ $menu->name }}</h3>
                    <p class="card__desc">{{ $menu->description }}</p>
                    <div class="card__foot">
                        <strong>Rp {{ number_format($menu->price, 0, ',', '.') }}</strong>
                        @if (isset($cart[$menu->id]))
                            <div class="stepper">
                                <button wire:click="decrement({{ $menu->id }})" aria-label="Kurangi">−</button>
                                <span>{{ $cart[$menu->id]['qty'] }}</span>
                                <button wire:click="add({{ $menu->id }})" aria-label="Tambah">+</button>
                            </div>
                        @else
                            <button class="add" wire:click="add({{ $menu->id }})">+ Tambah</button>
                        @endif
                    </div>
                </article>
            @empty
                <p class="empty">Menu tidak ditemukan.</p>
            @endforelse
        </div>
    </section>

    <aside class="cart {{ $cartOpen ? 'is-open' : '' }}">
        <div class="cart__head">
            <h2 class="h2-sm">Pesananmu</h2>
            <button class="cart__close" wire:click="$set('cartOpen', false)" aria-label="Tutup">✕</button>
        </div>

        @if (! $count)
            <div class="cart__empty">
                <span class="mini-cup"><span></span></span>
                <p>Keranjang masih kosong.<br>Tekan <b>+ Tambah</b> pada menu.</p>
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
                            <div class="stepper stepper--sm">
                                <button wire:click="decrement({{ $id }})">−</button>
                                <span>{{ $line['qty'] }}</span>
                                <button wire:click="add({{ $id }})">+</button>
                            </div>
                        </div>
                        <input class="input input--sm" wire:model.blur="cart.{{ $id }}.notes" placeholder="Catatan (mis. less sugar)" maxlength="100">
                    </li>
                @endforeach
            </ul>

            <div class="cart__form">
                <label class="label">Makan di mana?</label>
                <div class="seg">
                    <label class="{{ $type === 'take_away' ? 'is-active' : '' }}"><input type="radio" wire:model.live="type" value="take_away"> Bawa pulang</label>
                    <label class="{{ $type === 'dine_in' ? 'is-active' : '' }}"><input type="radio" wire:model.live="type" value="dine_in"> Makan di sini</label>
                </div>
                @if ($type === 'dine_in')
                    <input class="input" wire:model="table_no" placeholder="Nomor meja" inputmode="numeric">
                    @error('table_no') <p class="err">{{ $message }}</p> @enderror
                @endif

                <label class="label">Bayar pakai</label>
                @if ($qrisEnabled)
                    <div class="seg">
                        <label class="{{ $method === 'cash' ? 'is-active' : '' }}"><input type="radio" wire:model.live="method" value="cash"> Tunai di kasir</label>
                        <label class="{{ $method === 'qris' ? 'is-active' : '' }}"><input type="radio" wire:model.live="method" value="qris"> QRIS / e-wallet</label>
                    </div>
                @else
                    <p class="hint">💵 Tunai di kasir — sebutkan kode pesanan saat membayar.</p>
                @endif
                @error('method') <p class="err">{{ $message }}</p> @enderror

                <textarea class="input" wire:model="notes" rows="2" placeholder="Catatan untuk barista (opsional)" maxlength="255"></textarea>
            </div>

            @error('cart') <p class="err">{{ $message }}</p> @enderror

            <div class="cart__total">
                <span>Total</span>
                <strong>Rp {{ number_format($total, 0, ',', '.') }}</strong>
            </div>
            <button class="btn-order btn-block" wire:click="checkout" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="checkout">{{ auth()->check() ? 'Pesan sekarang' : 'Masuk untuk memesan' }}</span>
                <span wire:loading wire:target="checkout">Memproses…</span>
            </button>
        @endif
    </aside>

    @if ($count)
        <button class="cartbar" wire:click="$set('cartOpen', true)">
            <span>{{ $count }} item · Rp {{ number_format($total, 0, ',', '.') }}</span>
            <strong>Lihat keranjang →</strong>
        </button>
    @endif
</div>
