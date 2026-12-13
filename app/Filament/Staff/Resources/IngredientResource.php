<?php

namespace App\Filament\Staff\Resources;

use App\Filament\Resources\IngredientResource as OwnerIngredientResource;
use Filament\Tables\Table;

/** Karyawan: lihat stok + catat mutasi. Tambah/ubah/hapus bahan hanya owner. */
class IngredientResource extends OwnerIngredientResource
{
    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return parent::table($table)->actions([static::stockAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => IngredientResource\Pages\ManageIngredients::route('/')];
    }
}
