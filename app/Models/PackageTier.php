<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PackageTier extends Model
{
    protected $fillable = [
        'package_id',
        'pax_count',
        'price',
        'is_active',
    ];

    protected $casts = [
        'pax_count' => 'integer',
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function consumableMappings(): HasMany
    {
        return $this->hasMany(PackageConsumableMapping::class);
    }
}
