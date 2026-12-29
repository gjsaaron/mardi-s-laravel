<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgramSetting;
use App\Models\LoyaltyStampEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class LoyaltyService
{
    public function extractCardCode(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }
        if (preg_match('/(MBB-LOY-[A-Za-z0-9]{6,16})/i', $trimmed, $m) === 1) {
            return strtoupper($m[1]);
        }

        return strtoupper($trimmed);
    }

    public function generateCardCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        for ($attempt = 0; $attempt < 50; $attempt++) {
            $code = 'MBB-LOY-';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            if (! LoyaltyCard::where('card_code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Unable to generate a unique loyalty card code.');
    }

    public function findPublicCard(string $identifier): ?LoyaltyCard
    {
        $raw = trim($identifier);
        if ($raw === '') {
            return null;
        }

        $code = preg_match('/(MBB-LOY-[A-Za-z0-9]+)/i', $raw, $m) ? strtoupper($m[1]) : null;
        $phone = PhoneHelper::normalize($raw);
        $email = strtolower($raw);

        if ($code) {
            $card = LoyaltyCard::with(['customer', 'events.booking'])
                ->whereRaw('UPPER(card_code) = ?', [$code])
                ->first();
            if ($card) {
                return $card;
            }
        }

        return LoyaltyCard::with(['customer', 'events.booking'])
            ->whereHas('customer', function ($q) use ($phone, $email): void {
                $q->where(function ($inner) use ($phone, $email): void {
                    if (preg_match('/^09[0-9]{9}$/', $phone)) {
                        $inner->where('phone_normalized', $phone);
                    }
                    if (str_contains($email, '@')) {
                        $inner->orWhereRaw('LOWER(email) = ?', [$email]);
                    }
                });
            })
            ->first();
    }

    /**
     * @return array{needs_registration:bool, created_new:bool, phone_normalized:string, card:?LoyaltyCard}
     */
    public function enrollOrGetCard(string $phoneRaw, ?string $fullName = null, ?string $email = null): array
    {
        $phoneNorm = PhoneHelper::validatePhilippineMobile($phoneRaw);
        $cleanName = trim((string) $fullName);
        $cleanEmail = $email !== null && trim($email) !== '' ? strtolower(trim($email)) : null;

        return DB::transaction(function () use ($phoneRaw, $phoneNorm, $cleanName, $cleanEmail): array {
            $customer = Customer::where('phone_normalized', $phoneNorm)->lockForUpdate()->first();

            if (! $customer) {
                if ($cleanName === '') {
                    return [
                        'needs_registration' => true,
                        'created_new' => false,
                        'phone_normalized' => $phoneNorm,
                        'card' => null,
                    ];
                }

                $customer = Customer::create([
                    'full_name' => $cleanName,
                    'phone_raw' => trim($phoneRaw),
                    'phone_normalized' => $phoneNorm,
                    'email' => $cleanEmail,
                ]);
            } elseif ($cleanEmail !== null && ! $customer->email) {
                $customer->update(['email' => $cleanEmail]);
            }

            $existing = LoyaltyCard::with(['customer', 'events.booking'])
                ->where('customer_id', $customer->id)
                ->first();

            if ($existing) {
                return [
                    'needs_registration' => false,
                    'created_new' => false,
                    'phone_normalized' => $phoneNorm,
                    'card' => $existing,
                ];
            }

            $program = LoyaltyProgramSetting::current();
            if (! $program->is_active) {
                throw new RuntimeException('New loyalty card enrollment is currently paused.');
            }

            $card = LoyaltyCard::create([
                'customer_id' => $customer->id,
                'card_code' => $this->generateCardCode(),
            ]);

            return [
                'needs_registration' => false,
                'created_new' => true,
                'phone_normalized' => $phoneNorm,
                'card' => $card->load(['customer', 'events.booking']),
            ];
        });
    }

    public function issueCardForCustomer(Customer $customer): array
    {
        return DB::transaction(function () use ($customer): array {
            $existing = LoyaltyCard::where('customer_id', $customer->id)->lockForUpdate()->first();
            if ($existing) {
                return ['created_new' => false, 'card' => $existing->load(['customer', 'events.booking', 'events.user'])];
            }

            $card = LoyaltyCard::create([
                'customer_id' => $customer->id,
                'card_code' => $this->generateCardCode(),
            ]);

            return ['created_new' => true, 'card' => $card->load(['customer', 'events.booking', 'events.user'])];
        });
    }

    /**
     * Resolve a customer (and optional loyalty card) from QR payload, card code, booking ref, #ID, phone, or email.
     */
    public function adminLookupCustomer(string $query): ?Customer
    {
        $raw = trim($query);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/(MBB-LOY-[A-Za-z0-9]+)/i', $raw, $m)) {
            $card = LoyaltyCard::with('customer')->whereRaw('UPPER(card_code) = ?', [strtoupper($m[1])])->first();
            if ($card?->customer) {
                return $card->customer;
            }
        }

        if (preg_match('/(MBB-[0-9]{4}-[0-9]+)/i', $raw, $m)) {
            $booking = Booking::with('customer')->whereRaw('UPPER(reference_code) = ?', [strtoupper($m[1])])->first();
            if ($booking?->customer) {
                return $booking->customer;
            }
        }

        if (preg_match('/^(?:#|customer:)([0-9]+)$/i', $raw, $m)) {
            return Customer::find((int) $m[1]);
        }

        $phone = PhoneHelper::normalize($raw);
        if (preg_match('/^09[0-9]{9}$/', $phone)) {
            $byPhone = Customer::where('phone_normalized', $phone)->first();
            if ($byPhone) {
                return $byPhone;
            }
        }

        if (str_contains($raw, '@')) {
            return Customer::whereRaw('LOWER(email) = ?', [strtolower($raw)])->first();
        }

        return Customer::whereRaw('LOWER(full_name) LIKE ?', ['%' . strtolower($raw) . '%'])->first();
    }

    /**
     * @return array{event:LoyaltyStampEvent, card:LoyaltyCard, rewards_unlocked:int}
     */
    public function stampCard(string $cardCode, int $stampsToAdd, ?int $bookingId, ?string $note, int $userId): array
    {
        $code = $this->extractCardCode($cardCode);
        if ($stampsToAdd < 1 || $stampsToAdd > 10) {
            throw new InvalidArgumentException('Stamps to add must be between 1 and 10.');
        }

        return DB::transaction(function () use ($code, $stampsToAdd, $bookingId, $note, $userId): array {
            $program = LoyaltyProgramSetting::current();
            if (! $program->is_active) {
                throw new RuntimeException('The loyalty program is currently paused in Program Rules.');
            }
            $stampsRequired = max(2, (int) $program->stamps_required);

            /** @var LoyaltyCard|null $card */
            $card = LoyaltyCard::whereRaw('UPPER(card_code) = ?', [$code])->lockForUpdate()->first();
            if (! $card) {
                throw new RuntimeException("Loyalty card {$code} was not found.");
            }
            if (! $card->is_active) {
                throw new RuntimeException("Loyalty card {$card->card_code} is currently inactive.");
            }

            if ($bookingId !== null) {
                $booking = Booking::find($bookingId);
                if (! $booking) {
                    throw new RuntimeException('Linked booking was not found.');
                }
                if ($booking->customer_id !== $card->customer_id) {
                    throw new InvalidArgumentException('Selected booking does not belong to this loyalty card holder.');
                }
                if (in_array($booking->status, ['Cancelled', 'Rejected'], true)) {
                    throw new RuntimeException('Cancelled or rejected bookings cannot earn loyalty stamps.');
                }
                $dup = LoyaltyStampEvent::where('loyalty_card_id', $card->id)
                    ->where('related_booking_id', $bookingId)
                    ->where('event_type', 'Stamp')
                    ->exists();
                if ($dup) {
                    throw new RuntimeException('This booking has already been stamped on this loyalty card.');
                }
            }

            $totalProgress = $card->current_stamps + $stampsToAdd;
            $unlocked = intdiv($totalProgress, $stampsRequired);
            $newStamps = $totalProgress % $stampsRequired;

            $card->forceFill([
                'current_stamps' => $newStamps,
                'lifetime_stamps' => $card->lifetime_stamps + $stampsToAdd,
                'rewards_available' => $card->rewards_available + $unlocked,
                'last_stamped_at' => now(),
            ])->save();

            $event = $card->events()->create([
                'event_type' => 'Stamp',
                'stamps_delta' => $stampsToAdd,
                'rewards_delta' => $unlocked,
                'resulting_stamps' => $card->current_stamps,
                'resulting_rewards_available' => $card->rewards_available,
                'related_booking_id' => $bookingId,
                'user_id' => $userId,
                'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
            ]);

            return [
                'event' => $event,
                'card' => $card->fresh(['customer', 'events.booking', 'events.user']),
                'rewards_unlocked' => $unlocked,
            ];
        });
    }

    /**
     * @return array{event:LoyaltyStampEvent, card:LoyaltyCard}
     */
    public function redeemReward(string $cardCode, int $rewardsToRedeem, ?int $bookingId, ?string $note, int $userId): array
    {
        $code = $this->extractCardCode($cardCode);
        if ($rewardsToRedeem < 1 || $rewardsToRedeem > 10) {
            throw new InvalidArgumentException('Rewards to redeem must be between 1 and 10.');
        }

        return DB::transaction(function () use ($code, $rewardsToRedeem, $bookingId, $note, $userId): array {
            /** @var LoyaltyCard|null $card */
            $card = LoyaltyCard::whereRaw('UPPER(card_code) = ?', [$code])->lockForUpdate()->first();
            if (! $card) {
                throw new RuntimeException("Loyalty card {$code} was not found.");
            }
            if ($card->rewards_available < $rewardsToRedeem) {
                throw new RuntimeException("This card only has {$card->rewards_available} reward(s) available to redeem.");
            }
            if ($bookingId !== null) {
                $booking = Booking::find($bookingId);
                if (! $booking || $booking->customer_id !== $card->customer_id) {
                    throw new InvalidArgumentException('Selected booking does not belong to this loyalty card holder.');
                }
            }

            $card->forceFill([
                'rewards_available' => $card->rewards_available - $rewardsToRedeem,
                'rewards_redeemed' => $card->rewards_redeemed + $rewardsToRedeem,
            ])->save();

            $event = $card->events()->create([
                'event_type' => 'Redeem',
                'stamps_delta' => 0,
                'rewards_delta' => -$rewardsToRedeem,
                'resulting_stamps' => $card->current_stamps,
                'resulting_rewards_available' => $card->rewards_available,
                'related_booking_id' => $bookingId,
                'user_id' => $userId,
                'note' => $note !== null && trim($note) !== '' ? trim($note) : 'Reward redeemed via owner scanner',
            ]);

            return [
                'event' => $event,
                'card' => $card->fresh(['customer', 'events.booking', 'events.user']),
            ];
        });
    }

    /**
     * @return array{event:LoyaltyStampEvent, card:LoyaltyCard}
     */
    public function adjustStamps(string $cardCode, int $delta, string $note, int $userId): array
    {
        $code = $this->extractCardCode($cardCode);
        if ($delta === 0 || $delta < -10 || $delta > 10) {
            throw new InvalidArgumentException('Stamp adjustment must be a non-zero integer between -10 and 10.');
        }
        $cleanNote = trim($note);
        if ($cleanNote === '') {
            throw new InvalidArgumentException('A reason note is required for stamp adjustments.');
        }

        return DB::transaction(function () use ($code, $delta, $cleanNote, $userId): array {
            $stampsRequired = max(2, (int) LoyaltyProgramSetting::current()->stamps_required);

            /** @var LoyaltyCard|null $card */
            $card = LoyaltyCard::whereRaw('UPPER(card_code) = ?', [$code])->lockForUpdate()->first();
            if (! $card) {
                throw new RuntimeException("Loyalty card {$code} was not found.");
            }

            $rewardsDelta = 0;
            if ($delta > 0) {
                $totalProgress = $card->current_stamps + $delta;
                $rewardsDelta = intdiv($totalProgress, $stampsRequired);
                $newStamps = $totalProgress % $stampsRequired;
                $newLifetime = $card->lifetime_stamps + $delta;
                $newRewards = $card->rewards_available + $rewardsDelta;
            } else {
                if ($card->lifetime_stamps + $delta < 0) {
                    throw new RuntimeException('Cannot deduct more stamps than this card has earned.');
                }
                if ($card->current_stamps + $delta >= 0) {
                    $newStamps = $card->current_stamps + $delta;
                    $newRewards = $card->rewards_available;
                } else {
                    $deficit = -($card->current_stamps + $delta);
                    $rewardsNeeded = intdiv($deficit - 1, $stampsRequired) + 1;
                    if ($card->rewards_available < $rewardsNeeded) {
                        throw new RuntimeException('Cannot deduct stamps because the unlocked reward has already been redeemed.');
                    }
                    $newRewards = $card->rewards_available - $rewardsNeeded;
                    $newStamps = ($rewardsNeeded * $stampsRequired) - $deficit;
                    $rewardsDelta = -$rewardsNeeded;
                }
                $newLifetime = $card->lifetime_stamps + $delta;
            }

            $card->forceFill([
                'current_stamps' => $newStamps,
                'lifetime_stamps' => $newLifetime,
                'rewards_available' => $newRewards,
            ])->save();

            $event = $card->events()->create([
                'event_type' => 'Adjustment',
                'stamps_delta' => $delta,
                'rewards_delta' => $rewardsDelta,
                'resulting_stamps' => $card->current_stamps,
                'resulting_rewards_available' => $card->rewards_available,
                'user_id' => $userId,
                'note' => $cleanNote,
            ]);

            return [
                'event' => $event,
                'card' => $card->fresh(['customer', 'events.booking', 'events.user']),
            ];
        });
    }

    public function getSummaryKpis(): array
    {
        $todayStart = Carbon::today(config('app.timezone', 'Asia/Manila'))->startOfDay();
        $todayEnd = $todayStart->copy()->endOfDay();

        return [
            'total_cards' => LoyaltyCard::count(),
            'active_cards' => LoyaltyCard::where('is_active', true)->count(),
            'total_stamps_issued' => (int) LoyaltyCard::sum('lifetime_stamps'),
            'total_rewards_available' => (int) LoyaltyCard::sum('rewards_available'),
            'total_rewards_redeemed' => (int) LoyaltyCard::sum('rewards_redeemed'),
            'members_with_reward' => LoyaltyCard::where('is_active', true)->where('rewards_available', '>', 0)->count(),
            'stamps_today' => (int) LoyaltyStampEvent::where('event_type', 'Stamp')
                ->whereBetween('created_at', [$todayStart, $todayEnd])
                ->sum('stamps_delta'),
        ];
    }
}
