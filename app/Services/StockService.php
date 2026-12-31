<?php

namespace App\Services;

use App\Filament\Resources\IngredientResource;
use App\Filament\Staff\Resources\IngredientResource as StaffIngredientResource;
use App\Models\ActivityLog;
use App\Models\Ingredient;
use App\Models\StockMovement;
use App\Models\User;
use Filament\Notifications\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockService
{
    /**
     * Catat mutasi stok. type: in (tambah), out (kurang), adjust (set ke nilai qty).
     * Stok tidak pernah negatif: keluar melebihi stok akan dipotong ke 0 dan dicatat.
     */
    public function move(Ingredient $ingredient, string $type, float $qty, ?string $reason = null, ?Model $reference = null): StockMovement
    {
        if (! array_key_exists($type, StockMovement::TYPES)) {
            throw new InvalidArgumentException("Tipe mutasi tidak valid: {$type}");
        }
        if ($qty < 0 || ($type !== 'adjust' && $qty == 0)) {
            throw new InvalidArgumentException('Jumlah harus lebih dari 0.');
        }

        return DB::transaction(function () use ($ingredient, $type, $qty, $reason, $reference) {
            $ingredient = Ingredient::query()->lockForUpdate()->findOrFail($ingredient->id);
            $before = (float) $ingredient->stock;

            $after = match ($type) {
                'in' => $before + $qty,
                'out' => max(0, $before - $qty),
                'adjust' => $qty,
            };

            $ingredient->update(['stock' => $after]);

            $movement = $ingredient->movements()->create([
                'user_id' => auth()->id(),
                'type' => $type,
                'qty' => $qty,
                'stock_after' => $after,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'reason' => $reason,
            ]);

            ActivityLog::record('stock.'.$type, $ingredient, ['before' => $before, 'after' => $after, 'qty' => $qty]);

            // Beri tahu owner & karyawan sekali saat stok baru saja turun ke/di bawah minimum.
            if ($before > (float) $ingredient->min_stock && $after <= (float) $ingredient->min_stock) {
                $this->notifyLowStock($ingredient);
            }

            return $movement;
        });
    }

    private function notifyLowStock(Ingredient $ingredient): void
    {
        $recipients = User::query()->whereIn('role', [User::ROLE_OWNER, User::ROLE_EMPLOYEE])->where('is_active', true)->get();

        foreach ($recipients as $recipient) {
            $url = $recipient->isOwner()
                ? IngredientResource::getUrl('index', [], false, 'admin')
                : StaffIngredientResource::getUrl('index', [], false, 'staff');

            Notification::make()
                ->title('Stok '.$ingredient->name.' menipis')
                ->body('Sisa '.rtrim(rtrim(number_format((float) $ingredient->stock, 2, ',', '.'), '0'), ',').' '.$ingredient->unit.'. Ajukan pembelian jika perlu.')
                ->warning()
                ->icon('heroicon-o-exclamation-triangle')
                ->actions([Action::make('view')->label('Lihat stok')->button()->url($url)->markAsRead()])
            ->sendToDatabase($recipient);
        }
    }
}
