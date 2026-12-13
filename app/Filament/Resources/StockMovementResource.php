<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockMovementResource\Pages;
use App\Models\StockMovement;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class StockMovementResource extends Resource
{
    protected static ?string $model = StockMovement::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Persediaan';

    protected static ?string $modelLabel = 'Riwayat Stok';

    protected static ?string $pluralModelLabel = 'Riwayat Stok';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                Tables\Columns\TextColumn::make('ingredient.name')->label('Bahan')->searchable(),
                Tables\Columns\TextColumn::make('type')->label('Jenis')->badge()
                    ->formatStateUsing(fn ($state) => StockMovement::TYPES[$state] ?? $state)
                    ->color(fn ($state) => ['in' => 'success', 'out' => 'danger', 'adjust' => 'warning'][$state] ?? 'gray'),
                Tables\Columns\TextColumn::make('qty')->label('Jumlah'),
                Tables\Columns\TextColumn::make('stock_after')->label('Stok akhir'),
                Tables\Columns\TextColumn::make('user.name')->label('Oleh')->placeholder('Sistem'),
                Tables\Columns\TextColumn::make('reason')->label('Keterangan')->wrap(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')->options(StockMovement::TYPES)->label('Jenis'),
                Tables\Filters\SelectFilter::make('ingredient')->relationship('ingredient', 'name')->label('Bahan'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageStockMovements::route('/')];
    }
}
