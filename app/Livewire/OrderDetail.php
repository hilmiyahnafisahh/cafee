<?php

namespace App\Livewire;

use App\Models\Order;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.shop')]
#[Title('Detail Pesanan')]
class OrderDetail extends Component
{
    public Order $order;

    public function mount(Order $order): void
    {
        $this->authorize('view', $order);
        $this->order = $order;
    }

    public function pay(MidtransService $midtrans): void
    {
        $this->authorize('view', $this->order);
        $this->order->refresh();

        if ($this->order->status !== 'pending' || $this->order->payment?->method !== 'qris' || ! MidtransService::enabled()) {
            return;
        }

        try {
            $this->dispatch('snap-pay', token: $midtrans->snapToken($this->order->load('items', 'user', 'payment')));
        } catch (\Throwable $e) {
            report($e);
            $this->addError('pay', 'Gagal membuka pembayaran QRIS. Coba lagi sebentar, atau bayar tunai di kasir.');
        }
    }

    public function cancel(OrderService $orders): void
    {
        $this->authorize('cancel', $this->order);
        try {
            $orders->transition($this->order, 'cancelled');
        } catch (ValidationException) {
            $this->addError('pay', 'Pesanan ini sudah dibayar, jadi tidak bisa dibatalkan.');
        }
        $this->order->refresh();
    }

    public function render()
    {
        $this->order->refresh()->load('items', 'payment');

        return view('livewire.order-detail', ['qrisEnabled' => MidtransService::enabled()]);
    }
}
