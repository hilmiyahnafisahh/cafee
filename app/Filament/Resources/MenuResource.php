<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MenuResource\Pages;
use App\Models\ActivityLog;
use App\Models\Menu;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MenuResource extends Resource
{
    protected static ?string $model = Menu::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Master Data';

    protected static ?string $modelLabel = 'Menu';

    protected static ?string $pluralModelLabel = 'Menu';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Informasi Menu')->columns(2)->schema([
                Forms\Components\TextInput::make('name')->label('Nama')->required()->maxLength(100),
                Forms\Components\Select::make('category_id')->label('Kategori')->relationship('category', 'name')->required()->preload()
                    ->createOptionForm([Forms\Components\TextInput::make('name')->required()->maxLength(50)]),
                Forms\Components\TextInput::make('price')->label('Harga')->prefix('Rp')->numeric()->required()->minValue(0)->maxValue(10_000_000),
                Forms\Components\Toggle::make('is_available')->label('Tersedia')->default(true)->inline(false),
                Forms\Components\Textarea::make('description')->label('Deskripsi')->maxLength(500)->columnSpanFull(),
                Forms\Components\FileUpload::make('image')->label('Foto')->image()->directory('menus')->imageResizeMode('contain')->imageResizeTargetWidth('800')->imageResizeTargetHeight('800')->imageResizeUpscale(false)->maxSize(2048)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->columnSpanFull(),
            ]),
            Forms\Components\Section::make('Resep (bahan per 1 porsi)')
                ->description('Dipakai untuk memotong stok otomatis saat pesanan selesai.')
                ->schema([
                    Forms\Components\Repeater::make('recipes')->relationship()->hiddenLabel()->columns(2)->defaultItems(0)
                        ->addActionLabel('Tambah bahan')
                        ->schema([
                            Forms\Components\Select::make('ingredient_id')->label('Bahan')->relationship('ingredient', 'name')
                                ->required()->searchable()->preload()->distinct(),
                            Forms\Components\TextInput::make('qty')->label('Jumlah')->numeric()->required()->minValue(0.01),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')->label('')->circular(),
                Tables\Columns\TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('category.name')->label('Kategori')->badge(),
                Tables\Columns\TextColumn::make('price')->label('Harga')->rupiah()->sortable(),
                Tables\Columns\ToggleColumn::make('is_available')->label('Tersedia')
                    ->afterStateUpdated(fn (Menu $record, $state) => ActivityLog::record('menu.availability', $record, ['is_available' => $state])),
            ])
            ->filters([Tables\Filters\SelectFilter::make('category')->relationship('category', 'name')->label('Kategori')])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMenus::route('/'),
            'create' => Pages\CreateMenu::route('/create'),
            'edit' => Pages\EditMenu::route('/{record}/edit'),
        ];
    }
}
