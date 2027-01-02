<x-filament-panels::page>
    <div class="ghc-queue" wire:poll.10s>
        @foreach ($columns as $status => [$label, $orders])
            <section class="ghc-queue__col ghc-queue__col--{{ $status }}">
                <header><span>{{ $label }}</span><b>{{ $orders->count() }}</b></header>
                @forelse ($orders as $order)
                    <article class="ghc-queue__card" wire:key="q-{{ $order->id }}">
                        <div class="ghc-queue__top">
                            <strong>{{ $order->code }}</strong>
                            <small>{{ $order->created_at->diffForHumans(short: true) }}</small>
                        </div>
                        <p class="ghc-queue__who">{{ $order->customer_name }}, {{ \App\Models\Order::TYPES[$order->type] }}@if ($order->table_no), <b>Meja {{ $order->table_no }}</b>@endif</p>
                        <ul>
                            @foreach ($order->items as $item)
                                <li><b>{{ $item->qty }}×</b> {{ $item->menu_name }}@if ($item->notes) <em>({{ $item->notes }})</em>@endif</li>
                            @endforeach
                        </ul>
                        @if ($order->notes)<p class="ghc-queue__note">Catatan: {{ $order->notes }}</p>@endif
                        <x-filament::button class="w-full" :color="$status === 'ready' ? 'gray' : 'primary'" wire:click="advance({{ $order->id }})" wire:loading.attr="disabled">
                            {{ \App\Filament\Staff\Pages\OrderQueue::NEXT[$status][1] }}
                        </x-filament::button>
                    </article>
                @empty
                    <p class="ghc-queue__empty">Tidak ada pesanan</p>
                @endforelse
            </section>
        @endforeach
    </div>
</x-filament-panels::page>
