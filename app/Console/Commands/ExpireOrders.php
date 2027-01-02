<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Setting;
use App\Services\OrderService;
use Illuminate\Console\Command;

/** Batalkan otomatis pesanan online yang tidak dibayar: QRIS sesuai batas waktu, tunai setelah 2 jam. */
class ExpireOrders extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Batalkan pesanan yang tidak dibayar melewati batas waktu';

    public function handle(OrderService $orders): int
    {
        $qrisLimit = now()->subMinutes((int) Setting::get('payment_expiry_minutes', 15) + 5);
        $cashLimit = now()->subHours(2);

        $expired = Order::query()->where('status', 'pending')->whereNull('cashier_id')
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('created_at', '<', $qrisLimit)->whereHas('payment', fn ($p) => $p->where('method', 'qris')))
                ->orWhere(fn ($q) => $q->where('created_at', '<', $cashLimit)->whereHas('payment', fn ($p) => $p->where('method', 'cash'))))
            ->get();

        foreach ($expired as $order) {
            // Satu pesanan yang barusan dibayar tidak boleh menggagalkan sisanya.
            rescue(fn () => $orders->transition($order, 'cancelled'), report: false);
        }

        $this->info("{$expired->count()} pesanan dibatalkan.");

        return self::SUCCESS;
    }
}
