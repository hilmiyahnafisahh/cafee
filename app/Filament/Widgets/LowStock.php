<?php

namespace App\Filament\Widgets;

use App\Models\Ingredient;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LowStock extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?string $heading = 'Stok menipis';

    protected static ?int $sort = 4;

    public function table(Table $table): Table
    {
        return $table
            ->query(Ingredient::query()->low()->orderBy('stock'))
            ->paginated([5])
            ->emptyStateHeading('Semua stok aman')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Bahan'),
                Tables\Columns\TextColumn::make('stock')->label('Stok')->color('danger'),
                Tables\Columns\TextColumn::make('min_stock')->label('Minimum'),
                Tables\Columns\TextColumn::make('unit')->label('Satuan'),
            ]);
    }
}
