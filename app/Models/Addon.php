<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Addon extends Model
{
    protected $fillable = [
        'name',
        'description',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function tiers(): HasMany
    {
        return $this->hasMany(AddonTier::class)->orderBy('price');
    }

    public function activeTiers(): HasMany
    {
        return $this->hasMany(AddonTier::class)->where('is_active', true)->orderBy('price');
    }
}
