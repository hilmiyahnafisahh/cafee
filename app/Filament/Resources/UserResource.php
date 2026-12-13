<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Password;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Karyawan';

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Akun')->columns(2)->schema([
                Forms\Components\TextInput::make('name')->label('Nama')->required()->maxLength(100),
                Forms\Components\TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('phone')->label('No. HP')->tel()->maxLength(20),
                Forms\Components\Select::make('role')->label('Role')->options(User::ROLES)->required()->default(User::ROLE_EMPLOYEE)->live()
                    ->disabled(fn (?User $record) => $record?->is(auth()->user())),
                Forms\Components\TextInput::make('password')->password()->revealable()
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn ($state) => filled($state))
                    ->rule(Password::min(8))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Kosongkan jika tidak diubah.' : null),
                Forms\Components\Toggle::make('is_active')->label('Aktif')->default(true)->inline(false)
                    ->disabled(fn (?User $record) => $record?->is(auth()->user())),
            ]),
            Forms\Components\Section::make('Data Karyawan')->columns(2)
                ->relationship('employee')
                ->visible(fn (Forms\Get $get) => $get('role') === User::ROLE_EMPLOYEE)
                ->schema([
                    Forms\Components\TextInput::make('position')->label('Jabatan')->required()->maxLength(50)->datalist(['Barista', 'Kasir', 'Kitchen', 'Waiter', 'Cleaning']),
                    Forms\Components\DatePicker::make('joined_at')->label('Mulai kerja'),
                    Forms\Components\TimePicker::make('shift_start')->label('Jam masuk shift')->seconds(false)->required()->default('08:00'),
                    Forms\Components\TimePicker::make('shift_end')->label('Jam pulang shift')->seconds(false)->required()->default('16:00'),
                    Forms\Components\TextInput::make('base_salary')->label('Gaji pokok')->prefix('Rp')->numeric()->minValue(0)->default(0),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->searchable(),
                Tables\Columns\TextColumn::make('role')->badge()->formatStateUsing(fn ($state) => User::ROLES[$state] ?? $state),
                Tables\Columns\TextColumn::make('employee.position')->label('Jabatan')->placeholder('-'),
                Tables\Columns\IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([Tables\Filters\SelectFilter::make('role')->options(User::ROLES)])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
