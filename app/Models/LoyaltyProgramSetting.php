<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltyProgramSetting extends Model
{
    public $incrementing = false;

    protected $fillable = [
        'id',
        'program_name',
        'stamps_required',
        'reward_title',
        'reward_description',
        'is_active',
        'updated_by_user_id',
    ];

    protected $casts = [
        'stamps_required' => 'integer',
        'is_active' => 'boolean',
    ];

    public static function defaults(): array
    {
        return [
            'id' => 1,
            'program_name' => 'Bliss Club Loyalty',
            'stamps_required' => 5,
            'reward_title' => 'Free Mini Grazing Box or 10% Off Next Booking',
            'reward_description' => 'Collect 5 stamps by showing your digital loyalty QR at your event or pickup to enjoy a complimentary mini grazing box or 10% off your next grazing table.',
            'is_active' => true,
        ];
    }

    public static function current(): self
    {
        try {
            $row = self::find(1);
            if ($row) {
                return $row;
            }
        } catch (\Throwable) {
            // Safe fallback before migrations
        }

        return new self(self::defaults());
    }
}
