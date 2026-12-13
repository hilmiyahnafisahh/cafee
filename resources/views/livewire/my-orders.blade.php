<div class="wrap page" wire:poll.15s>
    <span class="eyebrow">riwayat</span>
    <h1 class="h1-sm">Pesanan saya</h1>

    <div class="orders">
        @forelse ($orders as $order)
            <a href="{{ route('orders.show', $order->code) }}" class="order-row" wire:key="o-{{ $order->id }}">
                <div>
                    <strong>{{ $order->code }}</strong>
                    <small>{{ $order->created_at->translatedFormat('d M Y, H:i') }} · {{ $order->items->sum('qty') }} item</small>
                </div>
                <div class="order-row__right">
                    <span class="status status--{{ $order->status }}">{{ \App\Models\Order::STATUSES[$order->status] }}</span>
                    <strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong>
                </div>
            </a>
        @empty
            <div class="cart__empty">
                <span class="mini-cup"><span></span></span>
                <p>Belum ada pesanan.</p>
                <a href="{{ route('shop') }}" class="btn-order">Pesan sekarang</a>
            </div>
        @endforelse
    </div>

    <div class="pager">{{ $orders->links() }}</div>
</div>
