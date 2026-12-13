<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ActivityLogResource\Pages;
use App\Models\ActivityLog;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ActivityLogResource extends Resource
{
    protected static ?string $model = ActivityLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'Pengaturan';

    protected static ?string $modelLabel = 'Log Aktivitas';

    protected static ?string $pluralModelLabel = 'Log Aktivitas';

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
                Tables\Columns\TextColumn::make('user.name')->label('Pengguna')->placeholder('Sistem'),
                Tables\Columns\TextColumn::make('action')->label('Aksi')->badge()->searchable(),
                Tables\Columns\TextColumn::make('subject_type')->label('Objek')->formatStateUsing(fn ($state, $record) => class_basename($state).' #'.$record->subject_id),
                Tables\Columns\TextColumn::make('changes')->label('Detail')->formatStateUsing(fn ($state) => json_encode($state, JSON_UNESCAPED_UNICODE))->wrap()->limit(80),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageActivityLogs::route('/')];
    }
}
