<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ingredient extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'unit', 'stock', 'min_stock', 'last_price', 'supplier', 'supplier_contact', 'purchase_link'];

    protected function casts(): array
    {
        return ['stock' => 'decimal:2', 'min_stock' => 'decimal:2', 'last_price' => 'integer'];
    }

    public function isLow(): bool
    {
        return (float) $this->stock <= (float) $this->min_stock;
    }

    public function scopeLow(Builder $query): Builder
    {
        return $query->whereColumn('stock', '<=', 'min_stock');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** Link WhatsApp dari nomor kontak supplier (08xx jadi 628xx). */
    public function whatsappUrl(): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $this->supplier_contact);
        if (strlen($digits) < 9) {
            return null;
        }

        return 'https://wa.me/'.preg_replace('/^0/', '62', $digits);
    }
}
