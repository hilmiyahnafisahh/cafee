<?php

namespace App\Filament\Staff\Widgets;

use App\Filament\Staff\Pages\Cashier;
use App\Filament\Staff\Pages\MyAttendance;
use App\Filament\Staff\Resources\IngredientResource;
use App\Filament\Staff\Resources\OrderResource;
use App\Models\Attendance;
use App\Models\Ingredient;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Ringkasan tugas karyawan hari ini, tiap kartu bisa diklik. */
class TodayOverview extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?string $pollingInterval = '15s';

    protected function getStats(): array
    {
        $att = Attendance::query()->where('user_id', auth()->id())->whereDate('date', today())->first();
        $waitingCash = Order::query()->where('status', 'pending')->whereHas('payment', fn ($q) => $q->where('method', 'cash'))->count();
        $toMake = Order::query()->whereIn('status', ['paid', 'processing'])->count();
        $ready = Order::query()->where('status', 'ready')->count();
        $low = Ingredient::query()->low()->count();

        return [
            Stat::make('Absensi hari ini', $att ? 'Masuk '.substr($att->clock_in, 0, 5) : 'Belum absen')
                ->description($att ? ($att->clock_out ? 'Pulang '.substr($att->clock_out, 0, 5) : 'Jangan lupa absen pulang') : 'Tekan untuk absen masuk')
                ->color($att ? 'success' : 'danger')->url(MyAttendance::getUrl()),
            Stat::make('Menunggu bayar di kasir', (string) $waitingCash)->description('Pesanan online bayar tunai')
                ->color($waitingCash ? 'warning' : 'gray')->url(Cashier::getUrl()),
            Stat::make('Perlu dibuat', (string) $toMake)->description('Sudah dibayar / sedang dibuat')
                ->color($toMake ? 'primary' : 'gray')->url(OrderResource::getUrl()),
            Stat::make('Siap diambil', (string) $ready)->color($ready ? 'success' : 'gray')->url(OrderResource::getUrl()),
            Stat::make('Stok menipis', (string) $low)->description('Ajukan pembelian jika perlu')
                ->color($low ? 'danger' : 'gray')->url(IngredientResource::getUrl()),
        ];
    }
}
