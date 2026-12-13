<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AttendanceResource\Pages;
use App\Models\Attendance;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AttendanceResource extends Resource
{
    protected static ?string $model = Attendance::class;

    protected static ?string $navigationIcon = 'heroicon-o-finger-print';

    protected static ?string $navigationGroup = 'Karyawan';

    protected static ?string $modelLabel = 'Absensi';

    protected static ?string $pluralModelLabel = 'Absensi';

    public static function statusColor(string $status): string
    {
        return ['hadir' => 'success', 'telat' => 'warning', 'izin' => 'info', 'sakit' => 'info', 'alpha' => 'danger'][$status] ?? 'gray';
    }

    /** Dipakai owner untuk koreksi / input izin, sakit, alpha. */
    public static function form(Form $form): Form
    {
        return $form->columns(2)->schema([
            Forms\Components\Select::make('user_id')->label('Karyawan')->required()
                ->options(User::query()->where('role', User::ROLE_EMPLOYEE)->pluck('name', 'id')),
            Forms\Components\DatePicker::make('date')->label('Tanggal')->required()->maxDate(now()),
            Forms\Components\TimePicker::make('clock_in')->label('Jam masuk')->seconds(false),
            Forms\Components\TimePicker::make('clock_out')->label('Jam pulang')->seconds(false)->after('clock_in'),
            Forms\Components\Select::make('status')->options(Attendance::STATUSES)->required(),
            Forms\Components\TextInput::make('note')->label('Catatan')->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('date')->label('Tanggal')->date('D, d M Y')->sortable(),
                Tables\Columns\TextColumn::make('user.name')->label('Karyawan')->searchable(),
                Tables\Columns\TextColumn::make('clock_in')->label('Masuk')->time('H:i')->placeholder('-'),
                Tables\Columns\TextColumn::make('clock_out')->label('Pulang')->time('H:i')->placeholder('-'),
                Tables\Columns\TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Attendance::STATUSES[$state])->color(fn ($state) => static::statusColor($state)),
                Tables\Columns\TextColumn::make('note')->label('Catatan')->placeholder('-'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('user_id')->label('Karyawan')->options(fn () => User::query()->where('role', User::ROLE_EMPLOYEE)->pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('status')->options(Attendance::STATUSES),
                Tables\Filters\Filter::make('this_month')->label('Bulan ini')->default()
                    ->query(fn ($query) => $query->whereBetween('date', [now()->startOfMonth(), now()->endOfMonth()])),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageAttendances::route('/')];
    }
}
