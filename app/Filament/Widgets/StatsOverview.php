<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Reports;
use App\Filament\Resources\AttendanceResource;
use App\Filament\Resources\IngredientResource;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\PurchaseRequestResource;
use App\Models\Attendance;
use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\PurchaseRequest;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected static ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $rp = fn (int $v) => 'Rp '.number_format($v, 0, ',', '.');
        $paid = ['paid', 'processing', 'ready', 'completed'];

        $today = (int) Order::query()->whereIn('status', $paid)->whereDate('created_at', today())->sum('total');
        $month = (int) Order::query()->whereIn('status', $paid)->whereBetween('created_at', [now()->startOfMonth(), now()])->sum('total');
        $expense = (int) Expense::query()->whereBetween('date', [now()->startOfMonth(), now()])->sum('amount');
        $employees = User::query()->where('role', User::ROLE_EMPLOYEE)->where('is_active', true)->count();
        $present = Attendance::query()->whereDate('date', today())->whereIn('status', ['hadir', 'telat'])->count();

        return [
            Stat::make('Omzet hari ini', $rp($today))
                ->description(Order::query()->whereDate('created_at', today())->count().' pesanan')->url(OrderResource::getUrl()),
            Stat::make('Omzet bulan ini', $rp($month))->description('Pengeluaran '.$rp($expense))->url(Reports::getUrl()),
            Stat::make('Laba kotor bulan ini', $rp($month - $expense))->color($month >= $expense ? 'success' : 'danger')->url(Reports::getUrl()),
            Stat::make('Stok menipis', (string) Ingredient::query()->low()->count())->color('danger')->description('bahan ≤ stok minimum')->url(IngredientResource::getUrl()),
            Stat::make('Pengajuan menunggu', (string) PurchaseRequest::query()->where('status', 'submitted')->count())->color('warning')->url(PurchaseRequestResource::getUrl()),
            Stat::make('Kehadiran hari ini', "{$present} / {$employees}")->url(AttendanceResource::getUrl()),
        ];
    }
}
