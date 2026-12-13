<?php

namespace App\Providers;

use App\Models\User;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Paksa HTTPS kalau APP_URL memakai https (aman di balik proxy hosting)
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Format Rupiah tanpa desimal: Rp 25.000
        $rupiah = fn ($state) => $state === null || $state === '' ? null : 'Rp '.number_format((int) $state, 0, ',', '.');
        TextColumn::macro('rupiah', function () use ($rupiah) {
            /** @var TextColumn $this */
            return $this->formatStateUsing($rupiah);
        });
        TextEntry::macro('rupiah', function () use ($rupiah) {
            /** @var TextEntry $this */
            return $this->formatStateUsing($rupiah);
        });

        // Hosting gratis sering tanpa cron: bersihkan pesanan kedaluwarsa paling sering 1x/menit saat ada request.
        if (! $this->app->runningInConsole()) {
            $this->app->terminating(function () {
                if (Cache::add('orders:expire:lock', true, 60)) {
                    rescue(fn () => Artisan::call('orders:expire'), report: false);
                }
            });
        }

        // Owner punya akses penuh, kecuali aturan yang secara eksplisit melarang
        // (approve pengajuan milik sendiri dicek di policy approve).
        Gate::before(function (User $user, string $ability) {
            if ($user->isOwner() && ! in_array($ability, ['approve', 'complete'], true)) {
                return true;
            }

            return null;
        });
    }
}
