@php
    $steps = ['pending' => 'Dipesan', 'paid' => 'Dibayar', 'processing' => 'Dibuat', 'ready' => 'Siap', 'completed' => 'Selesai'];
    $keys = array_keys($steps);
    $current = array_search($order->status, $keys, true);
    $payment = $order->payment;
@endphp
<main class="wrap page page--narrow" @if (! in_array($order->status, ['completed', 'cancelled'])) wire:poll.5s @endif>
    <a href="{{ route('orders.index') }}" class="back link">Semua pesanan</a>

    <div class="ticket">
        <div class="ticket__head">
            <div>
                <h1 class="code" aria-label="Kode pesanan {{ $order->code }}">{{ $order->code }}</h1>
                <p class="muted">{{ \App\Models\Order::TYPES[$order->type] }}@if ($order->table_no), meja {{ $order->table_no }}@endif<br>{{ $order->created_at->translatedFormat('d M Y, H:i') }}</p>
            </div>
            <span class="status status--{{ $order->status }}">{{ \App\Models\Order::STATUSES[$order->status] }}</span>
        </div>

        @if ($order->status === 'cancelled')
            <div class="note note--bad" style="margin-top:1rem">Pesanan ini dibatalkan.</div>
        @else
            <ol class="steps">
                @foreach ($steps as $key => $label)
                    <li class="{{ $loop->index <= $current ? 'is-done' : '' }} " @if ($loop->index === $current) aria-current="step" @endif><span></span>{{ $label }}</li>
                @endforeach
            </ol>
        @endif

        {{-- Petunjuk langkah berikutnya, bahasa sederhana --}}
        @if ($order->status === 'pending' && $payment?->method === 'cash')
            <div class="note note--warn">
                <strong>Langkah berikutnya:</strong> datang ke kasir, sebutkan kode <b>{{ $order->code }}</b>, lalu bayar
                <b>Rp {{ number_format($order->total, 0, ',', '.') }}</b>. Pesanan dibuat setelah dibayar.
            </div>
        @elseif ($order->status === 'pending' && $payment?->method === 'qris')
            <div class="note note--warn">
                <strong>Langkah berikutnya:</strong> tekan tombol di bawah, lalu scan QRIS atau pilih e-wallet. Status berubah otomatis setelah bayar.
            </div>
            @if ($qrisEnabled)
                <button class="btn btn--sun btn--block" wire:click="pay" wire:loading.attr="disabled">Bayar Rp {{ number_format($order->total, 0, ',', '.') }} sekarang</button>
            @endif
        @elseif ($order->status === 'ready')
            <div class="note note--good"><strong>Pesananmu siap!</strong> Silakan ambil di bar, sebutkan kode {{ $order->code }}.</div>
        @elseif (in_array($order->status, ['paid', 'processing']))
            <div class="note">Pembayaran diterima. Barista sedang menyiapkan pesananmu. Halaman ini berubah sendiri saat statusnya berganti.</div>
        @endif

        @error('pay') <p class="note note--bad" role="alert">{{ $message }}</p> @enderror

        <ul class="ticket__items">
            @foreach ($order->items as $item)
                <li>
                    <span>{{ $item->qty }}× {{ $item->menu_name }}@if ($item->notes)<small>{{ $item->notes }}</small>@endif</span>
                    <strong>Rp {{ number_format($item->qty * $item->price, 0, ',', '.') }}</strong>
                </li>
            @endforeach
        </ul>
        @if ($order->notes)<p class="muted">Catatan: {{ $order->notes }}</p>@endif
        <div class="total"><span>Total</span><strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong></div>
        <p class="muted">Pembayaran: {{ \App\Models\Payment::METHODS[$payment?->method] ?? '-' }}, {{ \App\Models\Payment::STATUSES[$payment?->status] ?? '-' }}</p>

        @can('cancel', $order)
            <button class="btn btn--danger" wire:click="cancel" wire:confirm="Yakin batalkan pesanan ini?">Batalkan pesanan</button>
        @endcan
    </div>

    @if ($qrisEnabled)
        <script src="{{ config('services.midtrans.snap_url') }}" data-client-key="{{ config('services.midtrans.client_key') }}"></script>
        <script>
            document.addEventListener('livewire:init', () => {
                Livewire.on('snap-pay', ({ token }) => window.snap.pay(token, {
                    onClose: () => {},
                }));
            });
        </script>
    @endif
</main>
