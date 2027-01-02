<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private StockService $stock) {}

    /**
     * @param  array<int, array{menu_id:int, qty:int, notes?:string|null}>  $items
     */
    public function create(?User $customer, array $items, string $type, ?string $tableNo = null, ?string $notes = null, ?User $cashier = null, ?string $customerName = null): Order
    {
        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Keranjang masih kosong.']);
        }

        return DB::transaction(function () use ($customer, $items, $type, $tableNo, $notes, $cashier, $customerName) {
            $menus = Menu::query()->whereIn('id', array_column($items, 'menu_id'))->get()->keyBy('id');

            $lines = [];
            foreach ($items as $item) {
                $menu = $menus->get($item['menu_id']);
                $qty = (int) $item['qty'];
                if ($qty < 1 || $qty > 99) {
                    throw ValidationException::withMessages(['items' => 'Jumlah tiap menu harus 1 sampai 99.']);
                }
                if (! $menu || ! $menu->is_available) {
                    throw ValidationException::withMessages(['items' => 'Menu "'.($menu->name ?? '#'.$item['menu_id']).'" sedang tidak tersedia.']);
                }
                $lines[] = [
                    'menu_id' => $menu->id,
                    'menu_name' => $menu->name,
                    'qty' => (int) $item['qty'],
                    'price' => $menu->price, // snapshot harga
                    'notes' => $item['notes'] ?? null,
                ];
            }

            $subtotal = array_sum(array_map(fn ($l) => $l['qty'] * $l['price'], $lines));

            $order = Order::create([
                'code' => $this->newCode(),
                'user_id' => $customer?->id,
                'cashier_id' => $cashier?->id,
                'customer_name' => $customerName ?? $customer?->name,
                'type' => $type,
                'table_no' => $type === 'dine_in' ? $tableNo : null,
                'status' => 'pending',
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'notes' => $notes,
            ]);
            $order->items()->createMany($lines);

            return $order;
        });
    }

    /**
     * Buat pesanan + catatan pembayaran. Tunai oleh kasir (POS) langsung lunas.
     *
     * @param  array<int, array{menu_id:int, qty:int, notes?:string|null}>  $items
     */
    public function place(?User $customer, array $items, string $type, string $method, ?string $tableNo = null, ?string $notes = null, ?User $cashier = null, ?string $customerName = null): Order
    {
        return DB::transaction(function () use ($customer, $items, $type, $method, $tableNo, $notes, $cashier, $customerName) {
            $order = $this->create($customer, $items, $type, $tableNo, $notes, $cashier, $customerName);

            $paidNow = $cashier !== null && $method === 'cash';

            $order->payments()->create([
                'method' => $method,
                'amount' => $order->total,
                'status' => $paidNow ? 'paid' : 'pending',
                'paid_at' => $paidNow ? now() : null,
                'midtrans_order_id' => $method === 'qris' ? $order->code : null,
            ]);

            if ($paidNow) {
                $this->transition($order, 'paid');
            }

            return $order->load('payment', 'items');
        });
    }

    /** Kode pendek & mudah diucapkan di kasir, mis. KS-7K4QP (tanpa huruf/angka yang mirip). */
    private function newCode(): string
    {
        do {
            $code = 'KS-'.collect(range(1, 5))->map(fn () => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)])->implode('');
        } while (Order::query()->where('code', $code)->exists());

        return $code;
    }

    public function transition(Order $order, string $status): Order
    {
        return DB::transaction(function () use ($order, $status) {
            // Baca ulang status sambil dikunci: dua klik bersamaan tidak boleh memotong stok dua kali.
            $order->status = Order::query()->lockForUpdate()->findOrFail($order->id)->status;
            $order->syncOriginalAttribute('status');

            if (! $order->canTransitionTo($status)) {
                throw ValidationException::withMessages(['status' => "Status tidak bisa diubah dari {$order->status} ke {$status}."]);
            }

            $order->update(['status' => $status]);

            if ($status === 'cancelled') {
                $order->payments()->where('status', 'pending')->update(['status' => 'failed']);
            }

            if ($status === 'completed') {
                $this->consumeIngredients($order);
            }

            return $order;
        });
    }

    /** Terima uang tunai di kasir untuk pesanan online yang masih menunggu bayar. */
    public function receiveCash(Order $order, User $cashier): Order
    {
        return DB::transaction(function () use ($order, $cashier) {
            $this->transition($order, 'paid');

            $payment = $order->payments()->latest('id')->firstOrFail();
            if ($payment->method !== 'cash') {
                throw ValidationException::withMessages(['status' => 'Pesanan ini tidak dibayar tunai.']);
            }
            $payment->update(['status' => 'paid', 'paid_at' => now()]);
            $order->update(['cashier_id' => $cashier->id]);

            return $order;
        });
    }

    /** Potong stok bahan sesuai resep tiap menu. */
    private function consumeIngredients(Order $order): void
    {
        $order->load('items.menu.recipes.ingredient');

        foreach ($order->items as $item) {
            foreach ($item->menu?->recipes ?? [] as $recipe) {
                $this->stock->move($recipe->ingredient, 'out', (float) $recipe->qty * $item->qty, 'Pesanan '.$order->code, $order);
            }
        }
    }
}
