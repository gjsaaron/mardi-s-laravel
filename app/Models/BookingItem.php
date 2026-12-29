<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingItem extends Model
{
    protected $fillable = [
        'booking_id',
        'item_type',
        'package_tier_id',
        'addon_tier_id',
        'custom_label',
        'quantity',
        'unit_price',
        'line_total',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (BookingItem $item): void {
            $item->line_total = round(((int) $item->quantity) * ((float) $item->unit_price), 2);
        });
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function packageTier(): BelongsTo
    {
        return $this->belongsTo(PackageTier::class);
    }

    public function addonTier(): BelongsTo
    {
        return $this->belongsTo(AddonTier::class);
    }

    public function displayLabel(): string
    {
        if ($this->item_type === 'Package' && $this->packageTier) {
            $pkgName = $this->packageTier->package?->name ?? 'Package';

            return "{$pkgName} ({$this->packageTier->pax_count} pax)";
        }
        if ($this->item_type === 'Addon' && $this->addonTier) {
            $addonName = $this->addonTier->addon?->name ?? 'Add-on';

            return "{$addonName} ({$this->addonTier->pax_label})";
        }

        return $this->custom_label ?: 'Custom Package';
    }
}
