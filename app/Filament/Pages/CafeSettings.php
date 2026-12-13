<?php

namespace App\Filament\Pages;

use App\Models\ActivityLog;
use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/** Owner mengisi/mengubah profil cafe & aturan operasional. */
class CafeSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'Pengaturan';

    protected static ?string $title = 'Profil & Aturan Cafe';

    protected static string $view = 'filament.pages.cafe-settings';

    public const KEYS = ['cafe_name', 'cafe_tagline', 'cafe_address', 'cafe_phone', 'cafe_instagram', 'cafe_maps_url', 'opening_hours', 'late_tolerance_minutes', 'payment_expiry_minutes'];

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(Setting::query()->whereIn('key', self::KEYS)->pluck('value', 'key')->all());
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Forms\Components\Section::make('Profil Cafe')->columns(2)->schema([
                Forms\Components\TextInput::make('cafe_name')->label('Nama cafe')->required()->maxLength(100),
                Forms\Components\TextInput::make('cafe_tagline')->label('Tagline')->maxLength(150),
                Forms\Components\Textarea::make('cafe_address')->label('Alamat')->maxLength(255)->columnSpanFull(),
                Forms\Components\TextInput::make('cafe_phone')->label('Telepon / WA')->maxLength(30),
                Forms\Components\TextInput::make('cafe_instagram')->label('Instagram')->maxLength(50),
                Forms\Components\TextInput::make('cafe_maps_url')->label('Link Google Maps')->url()->maxLength(255),
                Forms\Components\Textarea::make('opening_hours')->label('Jam operasional')->rows(5)->maxLength(255)
                    ->helperText('Satu baris per hari, contoh: Senin: Libur')->columnSpanFull(),
            ]),
            Forms\Components\Section::make('Aturan')->columns(2)->schema([
                Forms\Components\TextInput::make('late_tolerance_minutes')->label('Toleransi telat (menit)')->numeric()->minValue(0)->maxValue(120)->required(),
                Forms\Components\TextInput::make('payment_expiry_minutes')->label('Batas waktu bayar QRIS (menit)')->numeric()->minValue(5)->maxValue(120)->required(),
            ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach (self::KEYS as $key) {
            Setting::put($key, $data[$key] ?? null);
        }

        ActivityLog::record('settings.updated', null, $data);
        Notification::make()->title('Pengaturan disimpan')->success()->send();
    }
}
