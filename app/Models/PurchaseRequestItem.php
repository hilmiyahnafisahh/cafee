<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseRequestItem extends Model
{
    protected $fillable = ['purchase_request_id', 'ingredient_id', 'item_name', 'qty', 'unit', 'est_price', 'actual_price', 'supplier', 'supplier_contact', 'purchase_link'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:2', 'est_price' => 'integer', 'actual_price' => 'integer'];
    }

    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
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
