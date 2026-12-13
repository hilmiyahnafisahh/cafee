<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ExpenseResource\Pages;
use App\Models\Expense;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Transaksi';

    protected static ?string $modelLabel = 'Pengeluaran';

    protected static ?string $pluralModelLabel = 'Pengeluaran';

    public static function form(Form $form): Form
    {
        return $form->columns(2)->schema([
            Forms\Components\Select::make('category')->label('Kategori')->options(Expense::CATEGORIES)->required(),
            Forms\Components\DatePicker::make('date')->label('Tanggal')->default(now())->required()->maxDate(now()),
            Forms\Components\TextInput::make('amount')->label('Jumlah')->prefix('Rp')->numeric()->required()->minValue(1),
            Forms\Components\TextInput::make('description')->label('Keterangan')->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('date')->label('Tanggal')->date('d M Y')->sortable(),
                Tables\Columns\TextColumn::make('category')->label('Kategori')->badge()->formatStateUsing(fn ($state) => Expense::CATEGORIES[$state] ?? $state),
                Tables\Columns\TextColumn::make('description')->label('Keterangan')->searchable(),
                Tables\Columns\TextColumn::make('amount')->label('Jumlah')->rupiah()->sortable()
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->formatStateUsing(fn ($state) => 'Rp '.number_format((int) $state, 0, ',', '.'))),
                Tables\Columns\TextColumn::make('user.name')->label('Dicatat oleh')->placeholder('-'),
            ])
            ->filters([Tables\Filters\SelectFilter::make('category')->options(Expense::CATEGORIES)])
            ->actions([
                Tables\Actions\EditAction::make()->visible(fn (Expense $r) => $r->reference_id === null),
                Tables\Actions\DeleteAction::make()->visible(fn (Expense $r) => $r->reference_id === null),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageExpenses::route('/')];
    }
}
