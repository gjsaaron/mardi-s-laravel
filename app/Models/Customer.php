<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Model
{
    protected $fillable = [
        'full_name',
        'phone_raw',
        'phone_normalized',
        'email',
        'total_bookings_count',
        'is_repeat_customer',
    ];

    protected $casts = [
        'total_bookings_count' => 'integer',
        'is_repeat_customer' => 'boolean',
    ];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class)->orderByDesc('event_date')->orderByDesc('id');
    }

    public function loyaltyCard(): HasOne
    {
        return $this->hasOne(LoyaltyCard::class);
    }

    public function maskedPhone(): string
    {
        $p = (string) $this->phone_normalized;
        if (strlen($p) >= 8) {
            return substr($p, 0, 4) . '•••' . substr($p, -4);
        }

        return $p;
    }

    public function syncRepeatStats(): void
    {
        $count = $this->bookings()
            ->whereNotIn('status', ['Cancelled', 'Rejected'])
            ->count();

        $this->forceFill([
            'total_bookings_count' => $count,
            'is_repeat_customer' => $count >= 2,
        ])->save();
    }
}
