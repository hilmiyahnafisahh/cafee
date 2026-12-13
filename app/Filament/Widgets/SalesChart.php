<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;

class SalesChart extends ChartWidget
{
    protected static bool $isLazy = false;

    protected static ?string $heading = 'Omzet 14 hari terakhir';

    protected static ?int $sort = 2;

    protected function getData(): array
    {
        $days = collect(range(13, 0))->map(fn ($i) => today()->subDays($i));
        $totals = Order::query()
            ->whereIn('status', ['paid', 'processing', 'ready', 'completed'])
            ->where('created_at', '>=', $days->first())
            ->selectRaw('DATE(created_at) as d, SUM(total) as t')->groupBy('d')->pluck('t', 'd');

        return [
            'datasets' => [['label' => 'Omzet', 'data' => $days->map(fn ($d) => (int) ($totals[$d->toDateString()] ?? 0))->all()]],
            'labels' => $days->map(fn ($d) => $d->format('d/m'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
