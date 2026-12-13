<?php

namespace App\Filament\Staff\Pages;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Validation\ValidationException;

/** Kasir: input pesanan pelanggan yang datang langsung, bayar tunai = langsung lunas. */
class Cashier extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-calculator';

    protected static ?string $navigationLabel = 'Kasir';

    protected static ?string $title = 'Kasir';

    protected static ?int $navigationSort = -2;

    protected static string $view = 'filament.staff.cashier';

    public string $category = 'all';

    public string $search = '';

    /** @var array<int, int> menu_id => qty */
    public array $cart = [];

    public string $customerName = '';

    public string $type = 'dine_in';

    public string $tableNo = '';

    public int|string $cashReceived = '';

    public function add(int $id): void
    {
        $this->cart[$id] = min(99, ($this->cart[$id] ?? 0) + 1);
    }

    public function decrement(int $id): void
    {
        if (($this->cart[$id] ?? 0) <= 1) {
            unset($this->cart[$id]);
        } else {
            $this->cart[$id]--;
        }
    }

    public function clear(): void
    {
        $this->reset('cart', 'customerName', 'tableNo', 'cashReceived');
    }

    public function getTotalProperty(): int
    {
        $prices = Menu::query()->whereIn('id', array_keys($this->cart))->pluck('price', 'id');

        return (int) collect($this->cart)->map(fn ($qty, $id) => ($prices[$id] ?? 0) * $qty)->sum();
    }

    public function pay(OrderService $orders): void
    {
        $this->validate([
            'cart' => ['required', 'array', 'min:1'],
            'type' => ['required', 'in:dine_in,take_away'],
            'tableNo' => ['nullable', 'string', 'max:10'],
            'customerName' => ['nullable', 'string', 'max:100'],
            'cashReceived' => ['nullable', 'integer', 'min:0'],
        ], ['cart.required' => 'Pilih menu dulu.', 'cart.min' => 'Pilih menu dulu.']);

        if ($this->cashReceived !== '' && (int) $this->cashReceived < $this->total) {
            $this->addError('cashReceived', 'Uang diterima kurang dari total.');

            return;
        }

        try {
            $order = $orders->place(
                null,
                collect($this->cart)->map(fn ($qty, $id) => ['menu_id' => $id, 'qty' => $qty])->values()->all(),
                $this->type,
                'cash',
                $this->tableNo ?: null,
                null,
                auth()->user(),
                $this->customerName ?: 'Pelanggan kasir',
            );
        } catch (ValidationException $e) {
            Notification::make()->title(collect($e->errors())->flatten()->first())->danger()->send();

            return;
        }

        $change = $this->cashReceived !== '' ? (int) $this->cashReceived - $order->total : null;
        Notification::make()
            ->title('Pesanan '.$order->code.' lunas')
            ->body($change !== null ? 'Kembalian: Rp '.number_format($change, 0, ',', '.') : null)
            ->success()->persistent()->send();

        $this->clear();
    }

    /** Terima pembayaran tunai untuk pesanan online (dengan modal konfirmasi). */
    public function confirmCashAction(): Action
    {
        return Action::make('confirmCash')
            ->label('Terima')->color('success')->size('sm')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => 'Terima pembayaran '.(Order::find($arguments['order'] ?? 0)?->code ?? ''))
            ->modalDescription(fn (array $arguments) => 'Pastikan uang Rp '.number_format((int) Order::find($arguments['order'] ?? 0)?->total, 0, ',', '.').' sudah diterima.')
            ->modalSubmitActionLabel('Ya, sudah dibayar')
            ->action(function (array $arguments, OrderService $orders) {
                $order = Order::query()->with('payment')->find($arguments['order'] ?? 0);
                if (! $order || $order->status !== 'pending' || $order->payment?->method !== 'cash') {
                    return;
                }
                $order->payment->update(['status' => 'paid', 'paid_at' => now()]);
                $order->update(['cashier_id' => auth()->id()]);
                $orders->transition($order, 'paid');
                Notification::make()->title('Pembayaran '.$order->code.' diterima')->body('Pesanan masuk antrean untuk dibuat.')->success()->send();
            });
    }

    protected function getViewData(): array
    {
        return [
            'categories' => Category::query()->orderBy('sort')->get(),
            'menus' => Menu::query()->where('is_available', true)
                ->when($this->category !== 'all', fn ($q) => $q->where('category_id', $this->category))
                ->when($this->search !== '', fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
                ->orderBy('name')->get(),
            'cartMenus' => Menu::query()->whereIn('id', array_keys($this->cart))->get()->keyBy('id'),
            'waiting' => Order::query()->where('status', 'pending')
                ->whereHas('payment', fn ($q) => $q->where('method', 'cash'))->with('items')->latest()->get(),
        ];
    }
}
