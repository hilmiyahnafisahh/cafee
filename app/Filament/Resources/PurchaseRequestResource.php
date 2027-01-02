<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PurchaseRequestResource\Pages;
use App\Models\Ingredient;
use App\Models\PurchaseRequest;
use App\Services\PurchaseRequestService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PurchaseRequestResource extends Resource
{
    protected static ?string $model = PurchaseRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-check';

    protected static ?string $navigationGroup = 'Transaksi';

    protected static ?string $modelLabel = 'Pengajuan Pembelian';

    protected static ?string $pluralModelLabel = 'Pengajuan Pembelian';

    protected static ?string $recordTitleAttribute = 'code';

    public static function getNavigationBadge(): ?string
    {
        $count = PurchaseRequest::query()->where('status', 'submitted')->count();

        return $count ? (string) $count : null;
    }

    public static function statusColor(string $status): string
    {
        return ['submitted' => 'warning', 'approved' => 'info', 'rejected' => 'danger', 'completed' => 'success'][$status] ?? 'gray';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\Select::make('urgency')->label('Urgensi')->options(PurchaseRequest::URGENCIES)->default('normal')->required(),
                Forms\Components\Textarea::make('reason')->label('Kenapa perlu dibeli?')->placeholder('Contoh: stok susu tinggal 1 liter, cukup untuk hari ini saja')->required()->maxLength(500)->columnSpanFull(),
            ]),
            Forms\Components\Section::make('Barang yang diajukan')->schema([
                Forms\Components\Repeater::make('items')->relationship()->hiddenLabel()->columns(['default' => 1, 'sm' => 2, 'lg' => 4])->minItems(1)->required()
                    ->addActionLabel('Tambah barang')
                    ->schema([
                        Forms\Components\Select::make('ingredient_id')->label('Pilih dari stok (opsional)')->columnSpan(2)->options(Ingredient::query()->orderBy('name')->pluck('name', 'id'))
                            ->searchable()->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($ingredient = Ingredient::find($state)) {
                                    $set('item_name', $ingredient->name);
                                    $set('unit', $ingredient->unit);
                                    $set('est_price', $ingredient->last_price);
                                    $set('supplier', $ingredient->supplier);
                                    $set('supplier_contact', $ingredient->supplier_contact);
                                    $set('purchase_link', $ingredient->purchase_link);
                                }
                            })
                            ->helperText('Isian di bawah terisi otomatis.'),
                        Forms\Components\TextInput::make('item_name')->label('Nama barang')->required()->maxLength(100)->columnSpan(2),
                        Forms\Components\TextInput::make('qty')->label('Jumlah')->numeric()->required()->minValue(0.01),
                        Forms\Components\TextInput::make('unit')->label('Satuan')->required()->maxLength(20),
                        Forms\Components\TextInput::make('est_price')->label('Perkiraan harga per satuan')->prefix('Rp')->numeric()->required()->minValue(1)->columnSpan(2),
                        Forms\Components\TextInput::make('supplier')->label('Beli di (toko)')->maxLength(100)->columnSpan(2),
                        Forms\Components\TextInput::make('supplier_contact')->label('Kontak / WA')->tel()->maxLength(50)->columnSpan(2),
                        Forms\Components\TextInput::make('purchase_link')->label('Link order (Shopee/Tokopedia/web)')->url()->maxLength(500)->columnSpanFull(),
                    ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Kode')->searchable(),
                Tables\Columns\TextColumn::make('created_at')->label('Tanggal')->date('d M Y')->sortable(),
                Tables\Columns\TextColumn::make('requester.name')->label('Pengaju'),
                Tables\Columns\TextColumn::make('urgency')->label('Urgensi')->badge()->formatStateUsing(fn ($state) => PurchaseRequest::URGENCIES[$state])
                    ->color(fn ($state) => $state === 'high' ? 'danger' : 'gray'),
                Tables\Columns\TextColumn::make('total_estimate')->label('Estimasi')->rupiah(),
                Tables\Columns\TextColumn::make('total_actual')->label('Realisasi')->rupiah()->placeholder('-'),
                Tables\Columns\TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => PurchaseRequest::STATUSES[$state])->color(fn ($state) => static::statusColor($state)),
            ])
            ->filters([Tables\Filters\SelectFilter::make('status')->options(PurchaseRequest::STATUSES)])
            ->actions(static::workflowActions());
    }

    public static function workflowActions(): array
    {
        $service = fn () => app(PurchaseRequestService::class);

        return [
            Tables\Actions\Action::make('approve')->label('Setujui')->icon('heroicon-o-check')->color('success')->requiresConfirmation()
                ->visible(fn (PurchaseRequest $record) => auth()->user()->can('approve', $record))
                ->action(function (PurchaseRequest $record) use ($service) {
                    $service()->approve($record, auth()->user());
                    Notification::make()->title('Pengajuan disetujui')->success()->send();
                }),
            Tables\Actions\Action::make('reject')->label('Tolak')->icon('heroicon-o-x-mark')->color('danger')
                ->visible(fn (PurchaseRequest $record) => auth()->user()->can('approve', $record))
                ->form([Forms\Components\Textarea::make('reject_reason')->label('Alasan penolakan')->required()->maxLength(500)])
                ->action(function (PurchaseRequest $record, array $data) use ($service) {
                    $service()->reject($record, auth()->user(), $data['reject_reason']);
                    Notification::make()->title('Pengajuan ditolak')->warning()->send();
                }),
            Tables\Actions\Action::make('complete')->label('Input Realisasi')->icon('heroicon-o-receipt-percent')->color('primary')
                ->visible(fn (PurchaseRequest $record) => auth()->user()->can('complete', $record))
                ->fillForm(fn (PurchaseRequest $record) => ['prices' => $record->items->mapWithKeys(fn ($i) => [$i->id => $i->est_price])->all()])
                ->form(fn (PurchaseRequest $record) => [
                    Forms\Components\Fieldset::make('Harga riil per satuan')->schema(
                        $record->items->map(fn ($item) => Forms\Components\TextInput::make("prices.{$item->id}")
                            ->label("{$item->item_name} ({$item->qty} {$item->unit})")->prefix('Rp')->numeric()->required()->minValue(0))->all()
                    ),
                    Forms\Components\FileUpload::make('receipt_image')->label('Foto nota')->required()->disk('local')->visibility('private')->directory('receipts')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])->maxSize(4096),
                ])
                ->action(function (PurchaseRequest $record, array $data) use ($service) {
                    $service()->complete($record, array_map('intval', $data['prices'] ?? []), $data['receipt_image']);
                    Notification::make()->title('Pembelian selesai, stok bertambah')->success()->send();
                }),
            Tables\Actions\ViewAction::make(),
            Tables\Actions\EditAction::make()->visible(fn (PurchaseRequest $record) => auth()->user()->can('update', $record) && $record->status === 'submitted'),
        ];
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make()->columns(3)->schema([
                Infolists\Components\TextEntry::make('code')->label('Kode'),
                Infolists\Components\TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => PurchaseRequest::STATUSES[$state])->color(fn ($state) => static::statusColor($state)),
                Infolists\Components\TextEntry::make('urgency')->label('Urgensi')->formatStateUsing(fn ($state) => PurchaseRequest::URGENCIES[$state]),
                Infolists\Components\TextEntry::make('requester.name')->label('Pengaju'),
                Infolists\Components\TextEntry::make('approver.name')->label('Diproses oleh')->placeholder('-'),
                Infolists\Components\TextEntry::make('approved_at')->label('Disetujui')->dateTime('d M Y H:i')->placeholder('-'),
                Infolists\Components\TextEntry::make('reason')->label('Alasan')->columnSpanFull(),
                Infolists\Components\TextEntry::make('reject_reason')->label('Alasan ditolak')->columnSpanFull()->visible(fn ($record) => filled($record->reject_reason)),
            ]),
            Infolists\Components\Section::make('Barang')->schema([
                Infolists\Components\RepeatableEntry::make('items')->hiddenLabel()->columns(5)->schema([
                    Infolists\Components\TextEntry::make('supplier')->label('Beli di')->placeholder('-'),
                    Infolists\Components\TextEntry::make('supplier_contact')->label('Kontak')->placeholder('-')
                        ->url(fn ($record) => $record->whatsappUrl(), shouldOpenInNewTab: true)->color('primary'),
                    Infolists\Components\TextEntry::make('purchase_link')->label('Link order')->placeholder('-')
                        ->formatStateUsing(fn () => 'Buka link')->url(fn ($state) => $state, shouldOpenInNewTab: true)->color('primary')->columnSpan(3),
                    Infolists\Components\TextEntry::make('item_name')->label('Barang'),
                    Infolists\Components\TextEntry::make('qty')->label('Jumlah'),
                    Infolists\Components\TextEntry::make('unit')->label('Satuan'),
                    Infolists\Components\TextEntry::make('est_price')->label('Estimasi')->rupiah(),
                    Infolists\Components\TextEntry::make('actual_price')->label('Riil')->rupiah()->placeholder('-'),
                ]),
                Infolists\Components\TextEntry::make('total_estimate')->label('Total estimasi')->rupiah(),
                Infolists\Components\TextEntry::make('total_actual')->label('Total realisasi')->rupiah()->placeholder('-'),
                Infolists\Components\TextEntry::make('receipt_image')->label('Nota')->visible(fn ($record) => filled($record->receipt_image))
                    ->formatStateUsing(fn () => 'Buka nota')->icon('heroicon-o-document-text')->color('primary')
                    ->url(fn (PurchaseRequest $record) => route('receipts.show', $record), shouldOpenInNewTab: true),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPurchaseRequests::route('/'),
            'create' => Pages\CreatePurchaseRequest::route('/create'),
            'view' => Pages\ViewPurchaseRequest::route('/{record}'),
            'edit' => Pages\EditPurchaseRequest::route('/{record}/edit'),
        ];
    }
}
