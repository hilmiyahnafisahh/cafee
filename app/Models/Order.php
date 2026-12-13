<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const STATUSES = [
        'pending' => 'Menunggu Bayar',
        'paid' => 'Dibayar',
        'processing' => 'Diproses',
        'ready' => 'Siap Diambil',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    /** Transisi status yang diizinkan (hanya maju). */
    public const TRANSITIONS = [
        'pending' => ['paid', 'cancelled'],
        'paid' => ['processing'],
        'processing' => ['ready'],
        'ready' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    public const TYPES = ['dine_in' => 'Makan di sini', 'take_away' => 'Bawa pulang'];

    protected $fillable = ['code', 'user_id', 'cashier_id', 'customer_name', 'type', 'table_no', 'status', 'subtotal', 'total', 'notes'];

    protected function casts(): array
    {
        return ['subtotal' => 'integer', 'total' => 'integer'];
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }
}
