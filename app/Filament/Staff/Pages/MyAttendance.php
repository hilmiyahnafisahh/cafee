<?php

namespace App\Filament\Staff\Pages;

use App\Filament\Resources\AttendanceResource;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class MyAttendance extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-finger-print';

    protected static ?string $navigationLabel = 'Absensi Saya';

    protected static ?string $title = 'Absensi Saya';

    protected static ?int $navigationSort = -1;

    protected static string $view = 'filament.staff.my-attendance';

    public function getToday(): ?Attendance
    {
        return Attendance::query()->where('user_id', auth()->id())->whereDate('date', today())->first();
    }

    protected function getHeaderActions(): array
    {
        $today = $this->getToday();

        return [
            Action::make('clockIn')->label('Absen Masuk')->icon('heroicon-o-arrow-right-end-on-rectangle')->color('success')
                ->requiresConfirmation()->visible(! $today)
                ->action(fn () => $this->run(fn (AttendanceService $s) => $s->clockIn(auth()->user()), 'Absen masuk tercatat')),
            Action::make('clockOut')->label('Absen Pulang')->icon('heroicon-o-arrow-left-start-on-rectangle')->color('warning')
                ->requiresConfirmation()->visible($today && $today->clock_in && ! $today->clock_out)
                ->action(fn () => $this->run(fn (AttendanceService $s) => $s->clockOut(auth()->user()), 'Absen pulang tercatat')),
        ];
    }

    private function run(callable $callback, string $message): void
    {
        try {
            $callback(app(AttendanceService::class));
            Notification::make()->title($message)->success()->send();
            $this->redirect(static::getUrl(), navigate: true); // segarkan tombol masuk/pulang
        } catch (ValidationException $e) {
            Notification::make()->title(collect($e->errors())->flatten()->first())->danger()->send();
        }
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Attendance::query()->where('user_id', auth()->id()))
            ->defaultSort('date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('date')->label('Tanggal')->date('D, d M Y'),
                Tables\Columns\TextColumn::make('clock_in')->label('Masuk')->time('H:i')->placeholder('-'),
                Tables\Columns\TextColumn::make('clock_out')->label('Pulang')->time('H:i')->placeholder('-'),
                Tables\Columns\TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Attendance::STATUSES[$state])
                    ->color(fn ($state) => AttendanceResource::statusColor($state)),
                Tables\Columns\TextColumn::make('note')->label('Catatan')->placeholder('-'),
            ]);
    }
}
