<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageConsumableMapping extends Model
{
    protected $fillable = [
        'package_tier_id',
        'addon_tier_id',
        'inventory_item_id',
        'required_quantity',
    ];

    protected $casts = [
        'required_quantity' => 'decimal:2',
    ];

    public function packageTier(): BelongsTo
    {
        return $this->belongsTo(PackageTier::class);
    }

    public function addonTier(): BelongsTo
    {
        return $this->belongsTo(AddonTier::class);
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
