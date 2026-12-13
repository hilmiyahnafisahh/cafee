<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    public const TYPES = ['in' => 'Masuk', 'out' => 'Keluar', 'adjust' => 'Penyesuaian'];

    protected $fillable = ['ingredient_id', 'user_id', 'type', 'qty', 'stock_after', 'reference_type', 'reference_id', 'reason'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:2', 'stock_after' => 'decimal:2'];
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
