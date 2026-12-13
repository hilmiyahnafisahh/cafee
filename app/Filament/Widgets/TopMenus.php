<?php

namespace App\Filament\Widgets;

use App\Models\OrderItem;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TopMenus extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?string $heading = 'Menu terlaris bulan ini';

    protected static ?int $sort = 3;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                OrderItem::query()
                    ->selectRaw('MIN(order_items.id) as id, menu_name, SUM(qty) as sold, SUM(qty * price) as revenue')
                    ->whereHas('order', fn ($q) => $q->whereIn('status', ['paid', 'processing', 'ready', 'completed'])
                        ->where('created_at', '>=', now()->startOfMonth()))
                    ->groupBy('menu_name')
                    ->orderByDesc('sold')
            )
            ->paginated([5])
            ->columns([
                Tables\Columns\TextColumn::make('menu_name')->label('Menu'),
                Tables\Columns\TextColumn::make('sold')->label('Terjual'),
                Tables\Columns\TextColumn::make('revenue')->label('Omzet')->rupiah(),
            ]);
    }
}
