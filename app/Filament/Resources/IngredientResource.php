<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IngredientResource\Pages;
use App\Models\Ingredient;
use App\Models\StockMovement;
use App\Services\StockService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class IngredientResource extends Resource
{
    protected static ?string $model = Ingredient::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'Persediaan';

    protected static ?string $modelLabel = 'Bahan Baku';

    protected static ?string $pluralModelLabel = 'Stok Bahan Baku';

    public static function form(Form $form): Form
    {
        return $form->columns(2)->schema([
            Forms\Components\TextInput::make('name')->label('Nama')->required()->maxLength(100)->unique(ignoreRecord: true),
            Forms\Components\Select::make('unit')->label('Satuan')->required()
                ->options(['gram' => 'gram', 'kg' => 'kg', 'ml' => 'ml', 'liter' => 'liter', 'pcs' => 'pcs', 'pack' => 'pack']),
            Forms\Components\TextInput::make('stock')->label('Stok awal')->numeric()->minValue(0)->default(0)
                ->disabledOn('edit')->helperText('Setelah dibuat, ubah stok lewat tombol "Mutasi Stok".'),
            Forms\Components\TextInput::make('min_stock')->label('Stok minimum')->numeric()->minValue(0)->required(),
            Forms\Components\TextInput::make('last_price')->label('Harga per satuan')->prefix('Rp')->numeric()->minValue(0)->default(0),
            Forms\Components\Fieldset::make('Tempat beli (default)')->columns(3)->schema([
                Forms\Components\TextInput::make('supplier')->label('Toko / supplier')->maxLength(100),
                Forms\Components\TextInput::make('supplier_contact')->label('Kontak / WA')->tel()->maxLength(50),
                Forms\Components\TextInput::make('purchase_link')->label('Link toko online')->url()->maxLength(500)->placeholder('https://...'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Bahan')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('stock')->label('Stok')->sortable()
                    ->formatStateUsing(fn (Ingredient $r) => rtrim(rtrim(number_format((float) $r->stock, 2, ',', '.'), '0'), ',').' '.$r->unit)
                    ->color(fn (Ingredient $r) => $r->isLow() ? 'danger' : null)
                    ->icon(fn (Ingredient $r) => $r->isLow() ? 'heroicon-o-exclamation-triangle' : null),
                Tables\Columns\TextColumn::make('min_stock')->label('Minimum')->numeric(decimalPlaces: 0),
                Tables\Columns\TextColumn::make('last_price')->label('Harga/satuan')->rupiah(),
                Tables\Columns\TextColumn::make('supplier')->label('Tempat beli')->placeholder('-')
                    ->description(fn (Ingredient $r) => $r->supplier_contact)
                    ->url(fn (Ingredient $r) => $r->purchase_link ?: $r->whatsappUrl(), shouldOpenInNewTab: true),
            ])
            ->filters([Tables\Filters\Filter::make('low')->label('Stok menipis')->query(fn ($query) => $query->low())])
            ->actions([
                static::stockAction(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function stockAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('stock')
            ->label('Mutasi Stok')->icon('heroicon-o-arrows-up-down')->color('gray')
            ->form([
                Forms\Components\Select::make('type')->label('Jenis')->options(StockMovement::TYPES)->required()->live()
                    ->helperText('Penyesuaian = set stok ke jumlah hasil hitung fisik (stock opname).'),
                Forms\Components\TextInput::make('qty')->label('Jumlah')->numeric()->required()->minValue(0),
                Forms\Components\TextInput::make('reason')->label('Keterangan')->maxLength(255)
                    ->required(fn (Forms\Get $get) => in_array($get('type'), ['out', 'adjust'], true)),
            ])
            ->action(function (Ingredient $record, array $data) {
                app(StockService::class)->move($record, $data['type'], (float) $data['qty'], $data['reason'] ?? null);
                Notification::make()->title('Stok diperbarui')->success()->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageIngredients::route('/')];
    }
}
