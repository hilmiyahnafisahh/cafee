<?php

namespace App\Filament\Staff\Pages;

use App\Models\Order;
use App\Services\OrderService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Validation\ValidationException;

/** Papan antrean sederhana: satu tombol besar untuk memajukan status pesanan. */
class OrderQueue extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-queue-list';

    protected static ?string $navigationLabel = 'Antrean Pesanan';

    protected static ?string $title = 'Antrean Pesanan';

    protected static ?int $navigationSort = -1;

    protected static string $view = 'filament.staff.order-queue';

    public const NEXT = [
        'paid' => ['processing', 'Mulai buat'],
        'processing' => ['ready', 'Tandai siap'],
        'ready' => ['completed', 'Sudah diambil'],
    ];

    public static function getNavigationBadge(): ?string
    {
        $n = Order::query()->whereIn('status', ['paid', 'processing'])->count();

        return $n ? (string) $n : null;
    }

    public function advance(int $orderId, OrderService $orders): void
    {
        $order = Order::query()->findOrFail($orderId);
        $next = self::NEXT[$order->status][0] ?? null;
        if (! $next) {
            return;
        }

        try {
            $orders->transition($order, $next);
            Notification::make()->title($order->code.': '.Order::STATUSES[$next])->success()->send();
        } catch (ValidationException $e) {
            Notification::make()->title(collect($e->errors())->flatten()->first())->danger()->send();
        }
    }

    protected function getViewData(): array
    {
        $orders = Order::query()->whereIn('status', ['paid', 'processing', 'ready'])
            ->with('items')->oldest()->get()->groupBy('status');

        return [
            'columns' => [
                'paid' => ['Perlu dibuat', $orders->get('paid', collect())],
                'processing' => ['Sedang dibuat', $orders->get('processing', collect())],
                'ready' => ['Siap diambil', $orders->get('ready', collect())],
            ],
        ];
    }
}
