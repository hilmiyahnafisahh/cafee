<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseRequest extends Model
{
    public const STATUSES = [
        'submitted' => 'Diajukan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'completed' => 'Selesai',
    ];

    public const URGENCIES = ['low' => 'Rendah', 'normal' => 'Normal', 'high' => 'Mendesak'];

    protected $attributes = ['status' => 'submitted', 'urgency' => 'normal'];

    protected $fillable = ['code', 'requester_id', 'approver_id', 'status', 'urgency', 'reason', 'reject_reason',
        'total_estimate', 'total_actual', 'receipt_image', 'approved_at', 'completed_at'];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime', 'completed_at' => 'datetime', 'total_estimate' => 'integer', 'total_actual' => 'integer'];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseRequestItem::class);
    }

    public function recalculateEstimate(): void
    {
        $this->update(['total_estimate' => (int) $this->items()->get()->sum(fn ($i) => $i->qty * $i->est_price)]);
    }
}
