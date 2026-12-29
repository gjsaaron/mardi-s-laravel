<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoyaltyCard extends Model
{
    protected $fillable = [
        'customer_id',
        'card_code',
        'current_stamps',
        'lifetime_stamps',
        'rewards_available',
        'rewards_redeemed',
        'is_active',
        'last_stamped_at',
    ];

    protected $casts = [
        'current_stamps' => 'integer',
        'lifetime_stamps' => 'integer',
        'rewards_available' => 'integer',
        'rewards_redeemed' => 'integer',
        'is_active' => 'boolean',
        'last_stamped_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(LoyaltyStampEvent::class)->orderByDesc('created_at')->orderByDesc('id');
    }
}
