<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    public $incrementing = false;

    protected $fillable = [
        'id',
        'business_name',
        'tagline',
        'contact_mobile',
        'contact_email',
        'business_address',
        'payment_number',
        'down_payment_rate',
        'prep_lead_days',
        'stock_alert_min_days',
        'stock_alert_max_days',
        'default_daily_capacity',
        'payment_channels',
        'updated_by_user_id',
    ];

    protected $casts = [
        'down_payment_rate' => 'decimal:2',
        'prep_lead_days' => 'integer',
        'stock_alert_min_days' => 'integer',
        'stock_alert_max_days' => 'integer',
        'default_daily_capacity' => 'integer',
        'payment_channels' => 'array',
    ];

    public static function defaults(): array
    {
        return [
            'id' => 1,
            'business_name' => "Mardi's Bites & Bliss",
            'tagline' => 'Artisanal Grazing Tables & Curated Spreads',
            'contact_mobile' => '+63 917 555 0148',
            'contact_email' => 'hello@mardisbites.ph',
            'business_address' => 'Real, Calamba, Laguna',
            'payment_number' => '0917 555 0148',
            'down_payment_rate' => 0.50,
            'prep_lead_days' => 3,
            'stock_alert_min_days' => 3,
            'stock_alert_max_days' => 7,
            'default_daily_capacity' => 3,
            'payment_channels' => [
                ['method' => 'GCash', 'account_name' => "Mardi's Bites & Bliss", 'account_number' => '0917 555 0148', 'qr_image' => ''],
                ['method' => 'Maya', 'account_name' => "Mardi's Bites & Bliss", 'account_number' => '0917 555 0148', 'qr_image' => ''],
                ['method' => 'Bank Transfer (BPI)', 'account_name' => "Mardi's Bites & Bliss", 'account_number' => '1234-5678-90', 'qr_image' => ''],
            ],
        ];
    }

    public static function current(bool $fresh = false): self
    {
        if ($fresh) {
            Cache::forget('mardis.site_settings');
        }

        return Cache::remember('mardis.site_settings', 300, function (): self {
            try {
                $row = self::find(1);
                if ($row) {
                    return $row;
                }
            } catch (\Throwable) {
                // Fallback during initial boot before migrations
            }

            return new self(self::defaults());
        });
    }

    public function downPaymentPercent(): int
    {
        return (int) round(((float) $this->down_payment_rate) * 100);
    }

    public static function clearCache(): void
    {
        Cache::forget('mardis.site_settings');
    }
}
