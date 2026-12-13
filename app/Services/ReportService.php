<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Support\Carbon;

class ReportService
{
    public const PAID = ['paid', 'processing', 'ready', 'completed'];

    public function summary(Carbon $from, Carbon $to): array
    {
        $range = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];
        $orders = Order::query()->whereIn('status', self::PAID)->whereBetween('created_at', $range);

        $revenue = (int) (clone $orders)->sum('total');
        $count = (clone $orders)->count();
        $expense = (int) Expense::query()->whereBetween('date', [$from->toDateString(), $to->toDateString()])->sum('amount');

        $daily = (clone $orders)->selectRaw('DATE(created_at) as d, COUNT(*) as n, SUM(total) as t')->groupBy('d')->orderBy('d')->get();

        $topMenus = OrderItem::query()
            ->selectRaw('menu_name, SUM(qty) as qty, SUM(qty * price) as revenue')
            ->whereHas('order', fn ($q) => $q->whereIn('status', self::PAID)->whereBetween('created_at', $range))
            ->groupBy('menu_name')->orderByDesc('qty')->limit(10)->get();

        $byMethod = Payment::query()->where('status', 'paid')->whereBetween('paid_at', $range)
            ->selectRaw('method, COUNT(*) as n, SUM(amount) as t')->groupBy('method')->get();

        $expenses = Expense::query()->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('category, SUM(amount) as t')->groupBy('category')->get();

        return compact('from', 'to', 'revenue', 'count', 'expense', 'daily', 'topMenus', 'byMethod', 'expenses') + [
            'profit' => $revenue - $expense,
            'average' => $count ? intdiv($revenue, $count) : 0,
        ];
    }
}
