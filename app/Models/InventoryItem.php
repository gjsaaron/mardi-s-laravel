<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    protected $fillable = [
        'item_name',
        'category',
        'unit_of_measure',
        'current_stock',
        'reorder_threshold',
        'unit_cost',
        'is_active',
    ];

    protected $casts = [
        'current_stock' => 'decimal:2',
        'reorder_threshold' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(function (InventoryItem $item): void {
            if ($item->is_active && (float) $item->current_stock <= (float) $item->reorder_threshold) {
                $exists = AppNotification::query()
                    ->where('notification_type', 'Low_Stock_Restock')
                    ->where('related_inventory_item_id', $item->id)
                    ->where('is_read', false)
                    ->exists();

                if (! $exists) {
                    AppNotification::create([
                        'notification_type' => 'Low_Stock_Restock',
                        'title' => 'Low Stock Alert: ' . $item->item_name,
                        'message' => "{$item->item_name} is at {$item->current_stock} {$item->unit_of_measure} (reorder threshold: {$item->reorder_threshold} {$item->unit_of_measure}).",
                        'related_inventory_item_id' => $item->id,
                    ]);
                }
            }
        });
    }

    public function logs(): HasMany
    {
        return $this->hasMany(InventoryLog::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(PackageConsumableMapping::class);
    }

    public function isLowStock(): bool
    {
        return (float) $this->current_stock <= (float) $this->reorder_threshold;
    }
}
