<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryLog extends Model
{
    protected $fillable = [
        'inventory_item_id',
        'change_type',
        'quantity_change',
        'resulting_stock',
        'related_booking_id',
        'user_id',
        'remarks',
    ];

    protected $casts = [
        'quantity_change' => 'decimal:2',
        'resulting_stock' => 'decimal:2',
    ];

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'related_booking_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
