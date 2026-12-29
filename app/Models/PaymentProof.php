<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentProof extends Model
{
    protected $fillable = [
        'booking_id',
        'payment_stage',
        'amount_claimed',
        'reference_number',
        'file_path',
        'verification_status',
        'verified_amount',
        'rejection_reason',
        'verified_by_user_id',
        'verified_at',
        'uploaded_at',
    ];

    protected $casts = [
        'amount_claimed' => 'decimal:2',
        'verified_amount' => 'decimal:2',
        'verified_at' => 'datetime',
        'uploaded_at' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }
}
