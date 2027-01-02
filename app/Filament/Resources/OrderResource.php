<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationGroup = 'Transaksi';

    protected static ?string $modelLabel = 'Pesanan';

    protected static ?string $pluralModelLabel = 'Riwayat Pesanan';

    protected static ?string $navigationLabel = 'Riwayat Pesanan';

    protected static ?string $recordTitleAttribute = 'code';

    public static function canCreate(): bool
    {
        return false; // pesanan dibuat dari halaman customer / kasir
    }

    public static function statusColor(string $status): string
    {
        return ['pending' => 'warning', 'paid' => 'info', 'processing' => 'primary', 'ready' => 'success', 'completed' => 'gray', 'cancelled' => 'danger'][$status] ?? 'gray';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('15s')
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Kode')->searchable(),
                Tables\Columns\TextColumn::make('created_at')->label('Waktu')->dateTime('d M H:i')->sortable()->visibleFrom('lg'),
                Tables\Columns\TextColumn::make('customer_name')->label('Customer')->searchable(),
                Tables\Columns\TextColumn::make('type')->label('Tipe')->visibleFrom('xl')->formatStateUsing(fn ($state, Order $r) => Order::TYPES[$state].($r->table_no ? " · Meja {$r->table_no}" : '')),
                Tables\Columns\TextColumn::make('total')->label('Total')->rupiah()->sortable(),
                Tables\Columns\TextColumn::make('payment.method')->label('Bayar')->visibleFrom('xl')->formatStateUsing(fn ($state) => Payment::METHODS[$state] ?? '-'),
                Tables\Columns\TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Order::STATUSES[$state])->color(fn ($state) => static::statusColor($state)),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(Order::STATUSES),
                Tables\Filters\Filter::make('today')->label('Hari ini')->query(fn ($query) => $query->whereDate('created_at', today())),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make(array_slice(static::statusActions(), 0, -1))->label('Ubah status')->icon('heroicon-m-chevron-down')->button()->size('sm')->color('gray'),
            ])
            ->recordUrl(fn (Order $record) => static::getUrl('view', ['record' => $record]));
    }

    /** Tombol ubah status sesuai alur: pending → paid → processing → ready → completed. */
    public static function statusActions(): array
    {
        $step = fn (string $name, string $label, string $to, string $icon, string $color) => Tables\Actions\Action::make($name)
            ->label($label)->icon($icon)->color($color)->requiresConfirmation()
            ->visible(fn (Order $record) => $record->canTransitionTo($to) && auth()->user()->can('update', $record))
            ->action(function (Order $record) use ($to) {
                try {
                    app(OrderService::class)->transition($record, $to);
                } catch (ValidationException $e) {
                    Notification::make()->title(collect($e->errors())->flatten()->first())->danger()->send();

                    return;
                }
                Notification::make()->title('Status: '.Order::STATUSES[$to])->success()->send();
            });

        return [
            Tables\Actions\Action::make('confirmCash')->label('Terima Tunai')->icon('heroicon-o-banknotes')->color('success')
                ->requiresConfirmation()
                ->visible(fn (Order $record) => $record->status === 'pending' && $record->payment?->method === 'cash')
                ->action(function (Order $record) {
                    try {
                        app(OrderService::class)->receiveCash($record, auth()->user());
                    } catch (ValidationException $e) {
                        Notification::make()->title(collect($e->errors())->flatten()->first())->danger()->send();

                        return;
                    }
                    Notification::make()->title('Pembayaran tunai diterima')->success()->send();
                }),
            $step('process', 'Proses', 'processing', 'heroicon-o-fire', 'primary'),
            $step('ready', 'Siap', 'ready', 'heroicon-o-bell-alert', 'success'),
            $step('complete', 'Selesai', 'completed', 'heroicon-o-check-badge', 'gray'),
            $step('cancel', 'Batalkan', 'cancelled', 'heroicon-o-x-circle', 'danger'),
            Tables\Actions\ViewAction::make(),
        ];
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make()->columns(3)->schema([
                Infolists\Components\TextEntry::make('code')->label('Kode'),
                Infolists\Components\TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => Order::STATUSES[$state])->color(fn ($state) => static::statusColor($state)),
                Infolists\Components\TextEntry::make('created_at')->label('Waktu')->dateTime('d M Y H:i'),
                Infolists\Components\TextEntry::make('customer_name')->label('Customer'),
                Infolists\Components\TextEntry::make('type')->label('Tipe')->formatStateUsing(fn ($state) => Order::TYPES[$state]),
                Infolists\Components\TextEntry::make('table_no')->label('Meja')->placeholder('-'),
                Infolists\Components\TextEntry::make('payment.method')->label('Metode bayar')->formatStateUsing(fn ($state) => Payment::METHODS[$state] ?? '-'),
                Infolists\Components\TextEntry::make('payment.status')->label('Status bayar')->formatStateUsing(fn ($state) => Payment::STATUSES[$state] ?? '-'),
                Infolists\Components\TextEntry::make('cashier.name')->label('Kasir')->placeholder('-'),
                Infolists\Components\TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
            ]),
            Infolists\Components\Section::make('Item')->schema([
                Infolists\Components\RepeatableEntry::make('items')->hiddenLabel()->columns(4)->schema([
                    Infolists\Components\TextEntry::make('menu_name')->label('Menu'),
                    Infolists\Components\TextEntry::make('qty')->label('Qty'),
                    Infolists\Components\TextEntry::make('price')->label('Harga')->rupiah(),
                    Infolists\Components\TextEntry::make('notes')->label('Catatan')->placeholder('-'),
                ]),
                Infolists\Components\TextEntry::make('total')->label('Total')->rupiah()->weight('bold'),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'view' => Pages\ViewOrder::route('/{record}'),
        ];
    }
}
