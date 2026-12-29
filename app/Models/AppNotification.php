<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppNotification extends Model
{
    protected $table = 'app_notifications';

    protected $fillable = [
        'notification_type',
        'title',
        'message',
        'related_booking_id',
        'related_inventory_item_id',
        'is_read',
        'email_sent',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'email_sent' => 'boolean',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'related_booking_id');
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'related_inventory_item_id');
    }
}
