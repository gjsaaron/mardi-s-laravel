<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoyaltyStampEvent extends Model
{
    protected $fillable = [
        'loyalty_card_id',
        'event_type',
        'stamps_delta',
        'rewards_delta',
        'resulting_stamps',
        'resulting_rewards_available',
        'related_booking_id',
        'user_id',
        'note',
    ];

    protected $casts = [
        'stamps_delta' => 'integer',
        'rewards_delta' => 'integer',
        'resulting_stamps' => 'integer',
        'resulting_rewards_available' => 'integer',
    ];

    public function card(): BelongsTo
    {
        return $this->belongsTo(LoyaltyCard::class, 'loyalty_card_id');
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
