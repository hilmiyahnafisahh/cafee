@php($rp = fn ($v) => 'Rp '.number_format((int) $v, 0, ',', '.'))
<x-filament-panels::page>
    <div class="ghc-report__bar">
        <div class="ghc-report__presets">
            <x-filament::button size="sm" color="gray" wire:click="preset('today')">Hari ini</x-filament::button>
            <x-filament::button size="sm" color="gray" wire:click="preset('week')">Minggu ini</x-filament::button>
            <x-filament::button size="sm" color="gray" wire:click="preset('month')">Bulan ini</x-filament::button>
            <x-filament::button size="sm" color="gray" wire:click="preset('last_month')">Bulan lalu</x-filament::button>
        </div>
        <div class="ghc-report__dates">
            <x-filament::input.wrapper><x-filament::input type="date" wire:model.live="from" /></x-filament::input.wrapper>
            <span>s/d</span>
            <x-filament::input.wrapper><x-filament::input type="date" wire:model.live="to" /></x-filament::input.wrapper>
            <x-filament::button tag="a" icon="heroicon-m-arrow-down-tray" target="_blank"
                href="{{ route('reports.pdf', ['from' => $r['from']->toDateString(), 'to' => $r['to']->toDateString()]) }}">Unduh PDF</x-filament::button>
        </div>
    </div>

    <div class="ghc-report__stats">
        <x-filament::section><p class="ghc-muted">Omzet</p><p class="ghc-big">{{ $rp($r['revenue']) }}</p><p class="ghc-muted">{{ $r['count'] }} pesanan · rata-rata {{ $rp($r['average']) }}</p></x-filament::section>
        <x-filament::section><p class="ghc-muted">Pengeluaran</p><p class="ghc-big">{{ $rp($r['expense']) }}</p></x-filament::section>
        <x-filament::section><p class="ghc-muted">Laba kotor</p><p class="ghc-big" style="color: {{ $r['profit'] >= 0 ? '#1f5130' : '#b42318' }}">{{ $rp($r['profit']) }}</p><p class="ghc-muted">omzet − pengeluaran</p></x-filament::section>
    </div>

    <div class="ghc-report__grid">
        <x-filament::section heading="Penjualan per hari">
            <table class="ghc-table">
                <thead><tr><th>Tanggal</th><th>Pesanan</th><th>Omzet</th></tr></thead>
                <tbody>
                    @forelse ($r['daily'] as $d)
                        <tr><td>{{ \Illuminate\Support\Carbon::parse($d->d)->translatedFormat('D, d M Y') }}</td><td>{{ $d->n }}</td><td>{{ $rp($d->t) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="ghc-muted">Belum ada penjualan di periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>
        <div class="ghc-report__side">
            <x-filament::section heading="Menu terlaris">
                <table class="ghc-table">
                    <tbody>
                        @forelse ($r['topMenus'] as $m)
                            <tr><td>{{ $m->menu_name }}</td><td>{{ $m->qty }}×</td><td>{{ $rp($m->revenue) }}</td></tr>
                        @empty
                            <tr><td class="ghc-muted">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-filament::section>
            <x-filament::section heading="Metode pembayaran">
                <table class="ghc-table"><tbody>
                    @forelse ($r['byMethod'] as $p)
                        <tr><td>{{ \App\Models\Payment::METHODS[$p->method] ?? $p->method }}</td><td>{{ $p->n }}×</td><td>{{ $rp($p->t) }}</td></tr>
                    @empty
                        <tr><td class="ghc-muted">Belum ada data.</td></tr>
                    @endforelse
                </tbody></table>
            </x-filament::section>
            <x-filament::section heading="Pengeluaran per kategori">
                <table class="ghc-table"><tbody>
                    @forelse ($r['expenses'] as $e)
                        <tr><td>{{ \App\Models\Expense::CATEGORIES[$e->category] ?? $e->category }}</td><td>{{ $rp($e->t) }}</td></tr>
                    @empty
                        <tr><td class="ghc-muted">Belum ada data.</td></tr>
                    @endforelse
                </tbody></table>
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
