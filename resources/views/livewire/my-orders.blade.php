<main class="wrap page" wire:poll.15s>
    <h1>Pesanan saya</h1>

    @if ($orders->isEmpty())
        <div class="empty">
            @include('partials.cup')
            <p>Belum ada pesanan. Pesanan yang kamu buat akan muncul di sini.</p>
            <a href="{{ route('shop') }}" class="btn btn--primary">Lihat menu</a>
        </div>
    @else
        <div class="orders">
            @foreach ($orders as $order)
                <a href="{{ route('orders.show', $order->code) }}" class="order-row" wire:key="o-{{ $order->id }}">
                    <div>
                        <strong>{{ $order->code }}</strong>
                        <small>{{ $order->created_at->translatedFormat('d M Y, H:i') }}, {{ $order->items->sum('qty') }} item</small>
                    </div>
                    <div>
                        <span class="status status--{{ $order->status }}">{{ \App\Models\Order::STATUSES[$order->status] }}</span>
                        <strong class="price">Rp {{ number_format($order->total, 0, ',', '.') }}</strong>
                    </div>
                </a>
            @endforeach
        </div>
    @endif

    @if ($orders->hasPages())
        <nav class="pager" aria-label="Halaman">
            <button class="btn btn--outline" wire:click="previousPage" @disabled($orders->onFirstPage())>Sebelumnya</button>
            <span class="muted">Halaman {{ $orders->currentPage() }} dari {{ $orders->lastPage() }}</span>
            <button class="btn btn--outline" wire:click="nextPage" @disabled(! $orders->hasMorePages())>Berikutnya</button>
        </nav>
    @endif
</main>
