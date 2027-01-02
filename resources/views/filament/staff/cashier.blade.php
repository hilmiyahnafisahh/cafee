<x-filament-panels::page>
    <div class="ghc-pos">
        <div class="ghc-pos__menu">
            @if ($waiting->isNotEmpty())
                <x-filament::section heading="Menunggu bayar di kasir" description="Pesanan online yang pilih bayar tunai. Cocokkan kode, terima uang, lalu tekan Terima." wire:poll.15s>
                    <div class="ghc-pos__waiting">
                        @foreach ($waiting as $o)
                            <div class="ghc-pos__wait">
                                <div>
                                    <strong>{{ $o->code }}</strong>
                                    <small>{{ $o->customer_name }}, {{ $o->items->sum('qty') }} item</small>
                                </div>
                                <span class="ghc-pos__price">Rp {{ number_format($o->total, 0, ',', '.') }}</span>
                                {{ ($this->confirmCashAction)(['order' => $o->id]) }}
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            @endif

            <div class="ghc-pos__filters">
                <div class="ghc-chips">
                    <button type="button" class="ghc-chip {{ $category === 'all' ? 'is-active' : '' }}" wire:click="$set('category', 'all')">Semua</button>
                    @foreach ($categories as $c)
                        <button type="button" class="ghc-chip {{ (string) $category === (string) $c->id ? 'is-active' : '' }}" wire:click="$set('category', '{{ $c->id }}')">{{ $c->name }}</button>
                    @endforeach
                </div>
                <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                    <x-filament::input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari menu" aria-label="Cari menu" />
                </x-filament::input.wrapper>
            </div>

            <div class="ghc-pos__grid">
                @foreach ($menus as $m)
                    <button type="button" class="ghc-pos__item {{ isset($cart[$m->id]) ? 'is-picked' : '' }}" wire:click="add({{ $m->id }})" wire:key="pm-{{ $m->id }}">
                        @if (isset($cart[$m->id]))<span class="ghc-pos__qty">{{ $cart[$m->id] }}</span>@endif
                        <span class="ghc-pos__cat">{{ $m->category->name ?? '' }}</span>
                        <strong>{{ $m->name }}</strong>
                        <span class="ghc-pos__price">Rp {{ number_format($m->price, 0, ',', '.') }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <x-filament::section class="ghc-pos__cart" heading="Pesanan baru">
            @if (! $cart)
                <p class="ghc-muted">Ketuk menu di kiri untuk menambahkan.</p>
            @else
                <ul class="ghc-pos__lines">
                    @foreach ($cart as $id => $qty)
                        @php($m = $cartMenus[$id] ?? null)
                        @continue(! $m)
                        <li wire:key="pl-{{ $id }}">
                            <span>{{ $m->name }}<small>Rp {{ number_format($m->price * $qty, 0, ',', '.') }}</small></span>
                            <span class="ghc-pos__stepper">
                                <button type="button" wire:click="decrement({{ $id }})" aria-label="Kurangi {{ $m->name }}">−</button>
                                <b>{{ $qty }}</b>
                                <button type="button" wire:click="add({{ $id }})" aria-label="Tambah {{ $m->name }}">+</button>
                            </span>
                        </li>
                    @endforeach
                </ul>

                <div class="ghc-pos__form">
                    <x-filament::input.wrapper>
                        <x-filament::input wire:model="customerName" placeholder="Nama pelanggan (opsional)" aria-label="Nama pelanggan" />
                    </x-filament::input.wrapper>
                    <div class="ghc-pos__row">
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model.live="type">
                                <option value="dine_in">Makan di sini</option>
                                <option value="take_away">Bawa pulang</option>
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                        @if ($type === 'dine_in')
                            <x-filament::input.wrapper>
                                <x-filament::input wire:model="tableNo" placeholder="No. meja" aria-label="Nomor meja" />
                            </x-filament::input.wrapper>
                        @endif
                    </div>
                    <x-filament::input.wrapper prefix="Rp">
                        <x-filament::input type="number" wire:model.live.debounce.400ms="cashReceived" placeholder="Uang diterima (untuk hitung kembalian)" min="0" />
                    </x-filament::input.wrapper>
                    @error('cashReceived') <p class="ghc-err">{{ $message }}</p> @enderror
                </div>

                <div class="ghc-pos__total">
                    <span>Total</span><strong>Rp {{ number_format($this->total, 0, ',', '.') }}</strong>
                </div>
                @if ($cashReceived !== '' && (int) $cashReceived >= $this->total)
                    <div class="ghc-pos__change">Kembalian <strong>Rp {{ number_format((int) $cashReceived - $this->total, 0, ',', '.') }}</strong></div>
                @endif

                <div class="ghc-pos__actions">
                    <x-filament::button color="gray" wire:click="clear">Batal</x-filament::button>
                    <x-filament::button wire:click="pay" icon="heroicon-m-banknotes">Bayar Tunai</x-filament::button>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
