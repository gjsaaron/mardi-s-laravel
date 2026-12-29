<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    public const STATUSES = [
        'Pending Review',
        'Quote Sent',
        'Awaiting Down Payment',
        'Confirmed',
        'Completed',
        'Cancelled',
        'Rejected',
    ];

    protected $fillable = [
        'reference_code',
        'customer_id',
        'event_type',
        'event_date',
        'event_time',
        'event_location',
        'booking_source',
        'status',
        'special_requests',
        'promo_notes',
        'custom_package_label',
        'custom_pax_label',
        'total_price',
        'down_payment_verified',
        'amount_paid_total',
        'balance_due',
        'is_fully_paid',
        'dp_reminder_sent_at',
    ];

    protected $casts = [
        'event_date' => 'date:Y-m-d',
        'total_price' => 'decimal:2',
        'down_payment_verified' => 'decimal:2',
        'amount_paid_total' => 'decimal:2',
        'balance_due' => 'decimal:2',
        'is_fully_paid' => 'boolean',
        'dp_reminder_sent_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (Booking $booking): void {
            $total = max(0.0, (float) $booking->total_price);
            $paid = max(0.0, (float) $booking->amount_paid_total);
            $balance = max(0.0, round($total - $paid, 2));
            $booking->balance_due = $balance;
            $booking->is_fully_paid = $total > 0 && $balance <= 0.001;
        });

        static::saved(function (Booking $booking): void {
            if ($booking->customer_id) {
                $booking->customer?->syncRepeatStats();
            }
        });

        static::deleted(function (Booking $booking): void {
            if ($booking->customer_id) {
                $booking->customer?->syncRepeatStats();
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class)->orderBy('id');
    }

    public function paymentProofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class)->orderByDesc('uploaded_at')->orderByDesc('id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(TransactionLedger::class);
    }
}
