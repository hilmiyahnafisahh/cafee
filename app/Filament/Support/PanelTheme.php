<?php

namespace App\Filament\Support;

use Filament\Navigation\MenuItem;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

/** Tampilan bersama panel owner & karyawan. CSS tambahan ada di public/css/panel.css (tanpa build npm). */
class PanelTheme
{
    public static function apply(Panel $panel, string $role): Panel
    {
        return $panel
            ->brandLogo(fn () => view('filament.brand.logo', ['role' => $role]))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('favicon.svg'))
            ->font('Plus Jakarta Sans')
            ->colors([
                'primary' => Color::hex('#1d5c6d'),
                'gray' => Color::Slate,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'info' => Color::Sky,
            ])
            ->userMenuItems([
                MenuItem::make()->label('Lihat website')->icon('heroicon-o-globe-alt')->url('/'),
            ])
            ->darkMode(true)
            ->spa()
            ->maxContentWidth(MaxWidth::Full)
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('16rem')
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => new HtmlString(
                '<link rel="stylesheet" href="'.asset('css/panel.css').'?v='.filemtime(public_path('css/panel.css')).'">'
            ));
    }
}
