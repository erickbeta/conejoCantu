<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MerchOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'merch_id',
        'user_id',
        'order_token',
        'mercadopago_id',
        'product_title',
        'items_json',
        'quantity',
        'unit_price',
        'shipping_cost',
        'total_amount',
        'size_or_variant',
        'recipient_name',
        'recipient_email',
        'phone',
        'street_address',
        'neighborhood',
        'postal_code',
        'city',
        'state',
        'country',
        'references',
        'payment_status',
        'shipping_status',
        'carrier',
        'tracking_number',
    ];

    protected $casts = [
        'items_json' => 'array',
    ];

    public function merch(): BelongsTo
    {
        return $this->belongsTo(Merch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getFullAddressAttribute(): string
    {
        return "{$this->street_address}, Col. {$this->neighborhood}, C.P. {$this->postal_code}, {$this->city}, {$this->state}, {$this->country}";
    }
}
