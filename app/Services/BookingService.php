<?php

namespace App\Services;

use App\Mail\BrandedNotificationMail;
use App\Models\AddonTier;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Customer;
use App\Models\DailyCapacity;
use App\Models\InventoryItem;
use App\Models\InventoryLog;
use App\Models\PackageConsumableMapping;
use App\Models\PackageTier;
use App\Models\PaymentProof;
use App\Models\SiteSetting;
use App\Models\TransactionLedger;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class BookingService
{
    public function getMonthAvailability(int $year, int $month): array
    {
        $settings = SiteSetting::current();
        $defaultCap = max(1, (int) $settings->default_daily_capacity);

        $start = Carbon::createFromDate($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();

        $overrides = DailyCapacity::query()
            ->whereBetween('calendar_date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->keyBy('calendar_date');

        $counts = Booking::query()
            ->selectRaw('event_date, COUNT(*) as cnt')
            ->whereBetween('event_date', [$start->toDateString(), $end->toDateString()])
            ->whereIn('status', ['Confirmed', 'Completed'])
            ->groupBy('event_date')
            ->pluck('cnt', 'event_date');

        $days = [];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $iso = $d->toDateString();
            $override = $overrides->get($iso);
            $maxEvents = $override ? (int) $override->max_events : $defaultCap;
            $confirmed = (int) ($counts[$iso] ?? 0);
            $remaining = max(0, $maxEvents - $confirmed);

            $days[] = [
                'date' => $iso,
                'max_events' => $maxEvents,
                'confirmed_count' => $confirmed,
                'remaining_slots' => $remaining,
                'is_available' => $maxEvents > 0 && $remaining > 0,
                'note' => $override?->note,
            ];
        }

        return $days;
    }

    public function earliestBookableDate(): Carbon
    {
        $settings = SiteSetting::current();
        $leadDays = max(0, (int) $settings->prep_lead_days);
        $offset = $leadDays > 0 ? $leadDays + 1 : 0;

        return Carbon::today(config('app.timezone', 'Asia/Manila'))->addDays($offset);
    }

    public function assertDateCapacityAvailable(string $eventDate, ?int $excludeBookingId = null): void
    {
        $settings = SiteSetting::current();
        $override = DailyCapacity::query()->where('calendar_date', $eventDate)->lockForUpdate()->first();
        $maxEvents = $override ? (int) $override->max_events : max(1, (int) $settings->default_daily_capacity);

        if ($maxEvents === 0) {
            throw new RuntimeException("Event date {$eventDate} is blocked and not accepting bookings.");
        }

        $query = Booking::query()
            ->whereDate('event_date', $eventDate)
            ->whereIn('status', ['Confirmed', 'Completed']);

        if ($excludeBookingId !== null) {
            $query->where('id', '!=', $excludeBookingId);
        }

        $confirmedCount = $query->count();
        if ($confirmedCount >= $maxEvents) {
            throw new RuntimeException("Event date {$eventDate} is already at full capacity ({$confirmedCount}/{$maxEvents} events).");
        }
    }

    public function generateReferenceCode(int $year): string
    {
        $prefix = "MBB-{$year}-";
        $existing = Booking::query()
            ->where('reference_code', 'like', $prefix . '%')
            ->pluck('reference_code');

        $maxSeq = 0;
        foreach ($existing as $code) {
            if (preg_match('/^MBB-' . $year . '-([0-9]+)$/', (string) $code, $m)) {
                $maxSeq = max($maxSeq, (int) $m[1]);
            }
        }

        return $prefix . str_pad((string) ($maxSeq + 1), 4, '0', STR_PAD_LEFT);
    }

    public function upsertCustomer(string $fullName, string $phoneRaw, ?string $email): Customer
    {
        $phoneNorm = PhoneHelper::validatePhilippineMobile($phoneRaw);
        $cleanEmail = $email !== null && trim($email) !== '' ? strtolower(trim($email)) : null;

        $customer = Customer::query()->where('phone_normalized', $phoneNorm)->first();
        if (! $customer) {
            return Customer::create([
                'full_name' => trim($fullName),
                'phone_raw' => trim($phoneRaw),
                'phone_normalized' => $phoneNorm,
                'email' => $cleanEmail,
            ]);
        }

        $customer->fill([
            'full_name' => trim($fullName) !== '' ? trim($fullName) : $customer->full_name,
            'email' => $cleanEmail ?? $customer->email,
        ])->save();

        return $customer;
    }

    public function createStandardBooking(array $data): Booking
    {
        $eventDate = Carbon::parse($data['event_date'])->toDateString();
        $earliest = $this->earliestBookableDate();
        if (Carbon::parse($eventDate)->lt($earliest)) {
            $lead = SiteSetting::current()->prep_lead_days;
            throw new InvalidArgumentException("Bookings require at least {$lead} days advance prep notice. Earliest available date is {$earliest->toDateString()}.");
        }

        $rawItems = $data['items'] ?? [];
        if (! is_array($rawItems) || count($rawItems) === 0) {
            throw new InvalidArgumentException('At least one grazing package or add-on item is required.');
        }

        $booking = DB::transaction(function () use ($data, $eventDate, $rawItems): Booking {
            $this->assertDateCapacityAvailable($eventDate);

            $customer = $this->upsertCustomer(
                (string) $data['full_name'],
                (string) $data['phone'],
                $data['email'] ?? null
            );

            $resolvedItems = [];
            $totalPrice = 0.0;

            foreach ($rawItems as $item) {
                $type = (string) ($item['item_type'] ?? '');
                $qty = max(1, min(500, (int) ($item['quantity'] ?? 1)));

                if (in_array($type, ['Package', 'Package_Tier'], true)) {
                    $tier = PackageTier::with('package')
                        ->where('id', (int) ($item['package_tier_id'] ?? 0))
                        ->where('is_active', true)
                        ->first();
                    if (! $tier) {
                        throw new InvalidArgumentException('Selected package tier is no longer active.');
                    }
                    $unit = (float) $tier->price;
                    $totalPrice += $unit * $qty;
                    $resolvedItems[] = [
                        'item_type' => 'Package',
                        'package_tier_id' => $tier->id,
                        'addon_tier_id' => null,
                        'custom_label' => null,
                        'quantity' => $qty,
                        'unit_price' => $unit,
                    ];
                } elseif (in_array($type, ['Addon', 'Addon_Tier'], true)) {
                    $tier = AddonTier::with('addon')
                        ->where('id', (int) ($item['addon_tier_id'] ?? 0))
                        ->where('is_active', true)
                        ->first();
                    if (! $tier) {
                        throw new InvalidArgumentException('Selected add-on tier is no longer active.');
                    }
                    $unit = (float) $tier->price;
                    $totalPrice += $unit * $qty;
                    $resolvedItems[] = [
                        'item_type' => 'Addon',
                        'package_tier_id' => null,
                        'addon_tier_id' => $tier->id,
                        'custom_label' => null,
                        'quantity' => $qty,
                        'unit_price' => $unit,
                    ];
                }
            }

            if (empty($resolvedItems)) {
                throw new InvalidArgumentException('Please select a valid package tier.');
            }

            $refCode = $this->generateReferenceCode((int) date('Y'));
            $booking = Booking::create([
                'reference_code' => $refCode,
                'customer_id' => $customer->id,
                'event_type' => trim((string) $data['event_type']),
                'event_date' => $eventDate,
                'event_time' => ! empty($data['event_time']) ? trim((string) $data['event_time']) : null,
                'event_location' => trim((string) $data['event_location']),
                'booking_source' => 'Web_Standard',
                'status' => 'Pending Review',
                'special_requests' => ! empty($data['special_requests']) ? trim((string) $data['special_requests']) : null,
                'total_price' => round($totalPrice, 2),
                'down_payment_verified' => 0,
                'amount_paid_total' => 0,
            ]);

            foreach ($resolvedItems as $ri) {
                $booking->items()->create($ri);
            }

            AppNotification::create([
                'notification_type' => 'New_Booking',
                'title' => "New Booking Request: {$refCode}",
                'message' => "{$customer->full_name} requested {$booking->event_type} on {$eventDate} (Total: ₱" . number_format((float) $booking->total_price, 2) . ').',
                'related_booking_id' => $booking->id,
            ]);

            return $booking->load(['customer', 'items.packageTier.package', 'items.addonTier.addon']);
        });

        $this->sendBookingEmail(
            $booking,
            "Booking Request Received ({$booking->reference_code})",
            "We have received your grazing table booking request! Our team will review your event date and send you an approval email shortly."
        );

        return $booking;
    }

    public function createCustomQuote(array $data): Booking
    {
        $eventDate = Carbon::parse($data['event_date'])->toDateString();
        $earliest = $this->earliestBookableDate();
        if (Carbon::parse($eventDate)->lt($earliest)) {
            $lead = SiteSetting::current()->prep_lead_days;
            throw new InvalidArgumentException("Custom quotes require at least {$lead} days advance prep notice. Earliest available date is {$earliest->toDateString()}.");
        }

        $booking = DB::transaction(function () use ($data, $eventDate): Booking {
            $customer = $this->upsertCustomer(
                (string) $data['full_name'],
                (string) $data['phone'],
                $data['email'] ?? null
            );

            $refCode = $this->generateReferenceCode((int) date('Y'));
            $booking = Booking::create([
                'reference_code' => $refCode,
                'customer_id' => $customer->id,
                'event_type' => trim((string) $data['event_type']),
                'event_date' => $eventDate,
                'event_time' => ! empty($data['event_time']) ? trim((string) $data['event_time']) : null,
                'event_location' => trim((string) $data['event_location']),
                'booking_source' => 'Web_Custom_Quote',
                'status' => 'Pending Review',
                'custom_package_label' => trim((string) ($data['custom_package_label'] ?? 'Custom Grazing Table')),
                'custom_pax_label' => trim((string) ($data['custom_pax_label'] ?? 'Custom pax')),
                'special_requests' => ! empty($data['special_requests']) ? trim((string) $data['special_requests']) : null,
                'total_price' => 0,
            ]);

            AppNotification::create([
                'notification_type' => 'Custom_Quote',
                'title' => "Custom Quote Request: {$refCode}",
                'message' => "{$customer->full_name} requested a custom quote for {$booking->event_type} on {$eventDate} ({$booking->custom_pax_label}).",
                'related_booking_id' => $booking->id,
            ]);

            return $booking->load('customer');
        });

        $this->sendBookingEmail(
            $booking,
            "Custom Quote Request Received ({$booking->reference_code})",
            "Thank you for reaching out! We received your custom grazing inquiry and will prepare a tailored quotation for you shortly."
        );

        return $booking;
    }

    public function createManualBooking(array $data, int $userId): Booking
    {
        $eventDate = Carbon::parse($data['event_date'])->toDateString();
        $status = (string) ($data['status'] ?? 'Confirmed');
        if (! in_array($status, Booking::STATUSES, true)) {
            throw new InvalidArgumentException('Invalid booking status.');
        }

        return DB::transaction(function () use ($data, $eventDate, $status, $userId): Booking {
            if ($status === 'Confirmed') {
                $this->assertDateCapacityAvailable($eventDate);
            }

            $customer = $this->upsertCustomer(
                (string) $data['full_name'],
                (string) $data['phone'],
                $data['email'] ?? null
            );

            $totalPrice = max(0.0, round((float) ($data['total_price'] ?? 0), 2));
            $dpVerified = max(0.0, round((float) ($data['down_payment_verified'] ?? 0), 2));
            $refCode = $this->generateReferenceCode((int) date('Y'));

            $booking = Booking::create([
                'reference_code' => $refCode,
                'customer_id' => $customer->id,
                'event_type' => trim((string) $data['event_type']),
                'event_date' => $eventDate,
                'event_time' => ! empty($data['event_time']) ? trim((string) $data['event_time']) : null,
                'event_location' => trim((string) $data['event_location']),
                'booking_source' => 'Manual_WalkIn_Messenger',
                'status' => $status,
                'special_requests' => ! empty($data['special_requests']) ? trim((string) $data['special_requests']) : null,
                'promo_notes' => ! empty($data['promo_notes']) ? trim((string) $data['promo_notes']) : null,
                'total_price' => $totalPrice,
                'down_payment_verified' => $dpVerified,
                'amount_paid_total' => $dpVerified,
            ]);

            foreach (($data['items'] ?? []) as $item) {
                $itemType = (string) ($item['item_type'] ?? 'Custom');
                $qty = max(1, (int) ($item['quantity'] ?? 1));
                $unit = max(0.0, round((float) ($item['unit_price'] ?? 0), 2));
                $booking->items()->create([
                    'item_type' => in_array($itemType, ['Package', 'Addon', 'Custom'], true) ? $itemType : 'Custom',
                    'package_tier_id' => $itemType === 'Package' ? ($item['package_tier_id'] ?? null) : null,
                    'addon_tier_id' => $itemType === 'Addon' ? ($item['addon_tier_id'] ?? null) : null,
                    'custom_label' => $itemType === 'Custom' ? ($item['custom_label'] ?? 'Custom Item') : null,
                    'quantity' => $qty,
                    'unit_price' => $unit,
                ]);
            }

            if ($dpVerified > 0) {
                TransactionLedger::create([
                    'booking_id' => $booking->id,
                    'transaction_type' => 'Money_In',
                    'category' => 'Down Payment',
                    'description' => "Manual booking down payment ({$refCode} — {$customer->full_name})",
                    'amount' => $dpVerified,
                    'transaction_date' => now()->toDateString(),
                    'recorded_by_user_id' => $userId,
                ]);
            }

            return $booking->load(['customer', 'items']);
        });
    }

    public function trackBooking(string $referenceCode, string $contact): ?Booking
    {
        $ref = strtoupper(trim($referenceCode));
        $contactClean = trim($contact);
        if ($ref === '' || $contactClean === '') {
            return null;
        }

        $phoneNorm = PhoneHelper::normalize($contactClean);
        $emailNorm = strtolower($contactClean);

        return Booking::with(['customer', 'items.packageTier.package', 'items.addonTier.addon', 'paymentProofs'])
            ->whereRaw('UPPER(reference_code) = ?', [$ref])
            ->whereHas('customer', function ($q) use ($phoneNorm, $emailNorm): void {
                $q->where(function ($inner) use ($phoneNorm, $emailNorm): void {
                    if ($phoneNorm !== '') {
                        $inner->where('phone_normalized', $phoneNorm);
                    }
                    $inner->orWhereRaw('LOWER(email) = ?', [$emailNorm]);
                });
            })
            ->first();
    }

    public function uploadPaymentProof(
        Booking $booking,
        UploadedFile $file,
        string $paymentStage,
        float $amountClaimed,
        ?string $referenceNumber = null
    ): PaymentProof {
        if (! in_array($booking->status, ['Awaiting Down Payment', 'Confirmed'], true)) {
            throw new InvalidArgumentException('Payment receipts can only be uploaded after your booking is approved.');
        }
        if ($booking->is_fully_paid || (float) $booking->balance_due <= 0) {
            throw new InvalidArgumentException('This booking is already fully paid.');
        }

        $pendingExists = $booking->paymentProofs()->where('verification_status', 'Pending')->exists();
        if ($pendingExists) {
            throw new InvalidArgumentException('A payment proof is already pending owner verification for this booking.');
        }
        $rejectedCount = $booking->paymentProofs()->where('verification_status', 'Rejected')->count();
        if ($rejectedCount >= 3) {
            throw new InvalidArgumentException('Maximum payment receipt re-upload attempts reached. Please contact us directly.');
        }

        $ext = match ($file->getMimeType()) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new InvalidArgumentException('Receipt must be a valid JPEG, PNG, or WEBP image.'),
        };

        $filename = Str::random(32) . '.' . $ext;
        $disk = config('filesystems.disks.receipts') ? 'receipts' : 'local';
        Storage::disk($disk)->putFileAs('', $file, $filename);

        try {
            $proof = DB::transaction(function () use ($booking, $paymentStage, $amountClaimed, $referenceNumber, $filename): PaymentProof {
                $proof = $booking->paymentProofs()->create([
                    'payment_stage' => $paymentStage,
                    'amount_claimed' => round($amountClaimed, 2),
                    'reference_number' => $referenceNumber ? trim($referenceNumber) : null,
                    'file_path' => $filename,
                    'verification_status' => 'Pending',
                    'uploaded_at' => now(),
                ]);

                AppNotification::create([
                    'notification_type' => 'Receipt_Uploaded',
                    'title' => "Payment Receipt Uploaded: {$booking->reference_code}",
                    'message' => ($booking->customer?->full_name ?? 'Guest') . " uploaded a {$paymentStage} receipt for ₱" . number_format($amountClaimed, 2) . '.',
                    'related_booking_id' => $booking->id,
                ]);

                return $proof;
            });
        } catch (\Throwable $e) {
            Storage::disk($disk)->delete($filename);
            throw $e;
        }

        $this->sendBookingEmail(
            $booking,
            "Payment Proof Received ({$booking->reference_code})",
            'We received your payment receipt (₱' . number_format($amountClaimed, 2) . ') and it is now awaiting owner verification.'
        );

        return $proof;
    }

    public function transitionStatus(Booking $booking, string $action, array $payload, int $userId): Booking
    {
        $updated = DB::transaction(function () use ($booking, $action, $payload, $userId): Booking {
            /** @var Booking $locked */
            $locked = Booking::with(['customer', 'items'])->lockForUpdate()->findOrFail($booking->id);
            $settings = SiteSetting::current();
            $dpRate = max(0.10, min(1.00, (float) $settings->down_payment_rate));

            switch ($action) {
                case 'approve':
                    if (! in_array($locked->status, ['Pending Review', 'Quote Sent'], true)) {
                        throw new RuntimeException('Only Pending Review or Quote Sent bookings can be approved.');
                    }
                    if ((float) $locked->total_price <= 0) {
                        throw new RuntimeException('Set a valid quote price before approving this booking.');
                    }
                    $locked->status = 'Awaiting Down Payment';
                    $locked->save();
                    break;

                case 'set_quote':
                    $total = round((float) ($payload['total_price'] ?? 0), 2);
                    if ($total <= 0) {
                        throw new InvalidArgumentException('Quoted total price must be greater than zero.');
                    }
                    $locked->total_price = $total;
                    if (array_key_exists('promo_notes', $payload)) {
                        $locked->promo_notes = trim((string) $payload['promo_notes']) ?: null;
                    }
                    if (in_array($locked->status, ['Pending Review', 'Quote Sent'], true)) {
                        $locked->status = 'Quote Sent';
                    }
                    $locked->save();
                    break;

                case 'reject':
                    $locked->status = 'Rejected';
                    if (! empty($payload['rejection_reason'])) {
                        $locked->promo_notes = trim(($locked->promo_notes ? $locked->promo_notes . "\n" : '') . 'Rejected: ' . trim((string) $payload['rejection_reason']));
                    }
                    $locked->save();
                    break;

                case 'verify_payment':
                    $proof = PaymentProof::lockForUpdate()
                        ->where('id', (int) ($payload['proof_id'] ?? 0))
                        ->where('booking_id', $locked->id)
                        ->firstOrFail();
                    if ($proof->verification_status !== 'Pending') {
                        throw new RuntimeException('This payment proof has already been processed.');
                    }
                    $verifiedAmount = round((float) ($payload['verified_amount'] ?? $proof->amount_claimed), 2);
                    if ($verifiedAmount <= 0) {
                        throw new InvalidArgumentException('Verified amount must be greater than zero.');
                    }

                    $proof->forceFill([
                        'verification_status' => 'Verified',
                        'verified_amount' => $verifiedAmount,
                        'verified_by_user_id' => $userId,
                        'verified_at' => now(),
                    ])->save();

                    $locked->amount_paid_total = round((float) $locked->amount_paid_total + $verifiedAmount, 2);
                    if ($proof->payment_stage === 'Down_Payment' || (float) $locked->down_payment_verified <= 0) {
                        $locked->down_payment_verified = round((float) $locked->down_payment_verified + $verifiedAmount, 2);
                    }
                    if (in_array($locked->status, ['Pending Review', 'Quote Sent', 'Awaiting Down Payment'], true)) {
                        $this->assertDateCapacityAvailable($locked->event_date->toDateString(), $locked->id);
                        $locked->status = 'Confirmed';
                    }
                    $locked->save();

                    TransactionLedger::create([
                        'booking_id' => $locked->id,
                        'transaction_type' => 'Money_In',
                        'category' => $proof->payment_stage === 'Full_Balance' ? 'Final Balance' : 'Down Payment',
                        'description' => "Verified {$proof->payment_stage} for {$locked->reference_code}" . ($proof->reference_number ? " (Ref: {$proof->reference_number})" : ''),
                        'amount' => $verifiedAmount,
                        'transaction_date' => now()->toDateString(),
                        'recorded_by_user_id' => $userId,
                    ]);
                    break;

                case 'reject_payment':
                    $proof = PaymentProof::lockForUpdate()
                        ->where('id', (int) ($payload['proof_id'] ?? 0))
                        ->where('booking_id', $locked->id)
                        ->firstOrFail();
                    $reason = trim((string) ($payload['rejection_reason'] ?? ''));
                    if ($reason === '') {
                        throw new InvalidArgumentException('Please provide a rejection reason.');
                    }
                    $proof->forceFill([
                        'verification_status' => 'Rejected',
                        'rejection_reason' => $reason,
                        'verified_by_user_id' => $userId,
                        'verified_at' => now(),
                    ])->save();
                    break;

                case 'mark_dp_paid':
                    $dpAmount = round(((float) $locked->total_price) * $dpRate, 2);
                    $remainingDp = max(0.0, round($dpAmount - (float) $locked->amount_paid_total, 2));
                    if ($locked->status !== 'Confirmed') {
                        $this->assertDateCapacityAvailable($locked->event_date->toDateString(), $locked->id);
                        $locked->status = 'Confirmed';
                    }
                    if ($remainingDp > 0) {
                        $locked->amount_paid_total = round((float) $locked->amount_paid_total + $remainingDp, 2);
                        $locked->down_payment_verified = round((float) $locked->down_payment_verified + $remainingDp, 2);
                        TransactionLedger::create([
                            'booking_id' => $locked->id,
                            'transaction_type' => 'Money_In',
                            'category' => 'Down Payment',
                            'description' => "Direct down payment recorded for {$locked->reference_code}",
                            'amount' => $remainingDp,
                            'transaction_date' => now()->toDateString(),
                            'recorded_by_user_id' => $userId,
                        ]);
                    }
                    $locked->save();
                    break;

                case 'mark_fully_paid':
                    $remaining = max(0.0, round((float) $locked->total_price - (float) $locked->amount_paid_total, 2));
                    if ($locked->status === 'Awaiting Down Payment') {
                        $this->assertDateCapacityAvailable($locked->event_date->toDateString(), $locked->id);
                        $locked->status = 'Confirmed';
                    }
                    if ($remaining > 0) {
                        $locked->amount_paid_total = round((float) $locked->amount_paid_total + $remaining, 2);
                        if ((float) $locked->down_payment_verified <= 0) {
                            $locked->down_payment_verified = round(((float) $locked->total_price) * $dpRate, 2);
                        }
                        TransactionLedger::create([
                            'booking_id' => $locked->id,
                            'transaction_type' => 'Money_In',
                            'category' => 'Final Balance',
                            'description' => "Remaining balance settled for {$locked->reference_code}",
                            'amount' => $remaining,
                            'transaction_date' => now()->toDateString(),
                            'recorded_by_user_id' => $userId,
                        ]);
                    }
                    $locked->save();
                    break;

                case 'complete':
                    if ($locked->status !== 'Confirmed') {
                        throw new RuntimeException('Only Confirmed bookings can be marked Completed.');
                    }
                    $locked->status = 'Completed';
                    $locked->save();
                    $this->deductBookingConsumables($locked, $userId);
                    break;

                case 'reschedule':
                    $newDate = Carbon::parse((string) ($payload['new_event_date'] ?? ''))->toDateString();
                    if ($locked->status === 'Confirmed') {
                        $this->assertDateCapacityAvailable($newDate, $locked->id);
                    }
                    $locked->event_date = $newDate;
                    if (array_key_exists('new_event_time', $payload) && trim((string) $payload['new_event_time']) !== '') {
                        $locked->event_time = trim((string) $payload['new_event_time']);
                    }
                    $locked->save();
                    break;

                case 'cancel':
                    $refund = max(0.0, round((float) ($payload['refund_amount'] ?? 0), 2));
                    $locked->status = 'Cancelled';
                    $locked->save();
                    if ($refund > 0) {
                        TransactionLedger::create([
                            'booking_id' => $locked->id,
                            'transaction_type' => 'Money_Out',
                            'category' => 'Customer Refund',
                            'description' => "Refund issued for cancelled booking {$locked->reference_code}",
                            'amount' => $refund,
                            'transaction_date' => now()->toDateString(),
                            'recorded_by_user_id' => $userId,
                        ]);
                    }
                    break;

                default:
                    throw new InvalidArgumentException("Unknown booking action: {$action}");
            }

            return $locked->fresh(['customer', 'items.packageTier.package', 'items.addonTier.addon', 'paymentProofs']);
        });

        // Customer status email notifications
        if ($action === 'approve') {
            $dpPct = SiteSetting::current()->downPaymentPercent();
            $this->sendBookingEmail(
                $updated,
                "Booking Approved — Ready for {$dpPct}% Down Payment ({$updated->reference_code})",
                "Great news! Your event date is available and your booking is approved. Please use the Booking Tracker link below to view our payment QR codes and upload your {$dpPct}% down payment receipt within 4 days to lock your slot."
            );
        } elseif ($action === 'set_quote') {
            $this->sendBookingEmail(
                $updated,
                "Your Custom Quote Is Ready ({$updated->reference_code})",
                'We have prepared your custom grazing table quotation totaling ₱' . number_format((float) $updated->total_price, 2) . '. Review your quote anytime via the Booking Tracker.'
            );
        } elseif (in_array($action, ['verify_payment', 'mark_dp_paid', 'mark_fully_paid'], true)) {
            $this->sendBookingEmail(
                $updated,
                "Payment Verified & Booking Updated ({$updated->reference_code})",
                "Thank you! Your payment has been verified. Current status: {$updated->status}. Remaining balance: ₱" . number_format((float) $updated->balance_due, 2) . '.'
            );
        }

        return $updated;
    }

    private function deductBookingConsumables(Booking $booking, int $userId): void
    {
        $alreadyDeducted = InventoryLog::query()
            ->where('related_booking_id', $booking->id)
            ->where('change_type', 'Event_Deduction')
            ->exists();
        if ($alreadyDeducted) {
            return;
        }

        $requirements = $this->calculateConsumableRequirements($booking);
        foreach ($requirements as $req) {
            /** @var InventoryItem|null $inv */
            $inv = InventoryItem::lockForUpdate()->find($req['inventory_item_id']);
            if (! $inv) {
                continue;
            }
            $deduct = min((float) $inv->current_stock, (float) $req['required_qty']);
            if ($deduct <= 0) {
                continue;
            }
            $inv->current_stock = round((float) $inv->current_stock - $deduct, 2);
            $inv->save();

            InventoryLog::create([
                'inventory_item_id' => $inv->id,
                'change_type' => 'Event_Deduction',
                'quantity_change' => -$deduct,
                'resulting_stock' => $inv->current_stock,
                'related_booking_id' => $booking->id,
                'user_id' => $userId,
                'remarks' => "Auto-deducted on completion of {$booking->reference_code}",
            ]);
        }
    }

    /**
     * @return array<int, array{inventory_item_id:int, item_name:string, unit_of_measure:string, required_qty:float, current_stock:float, deficit:float}>
     */
    public function calculateConsumableRequirements(Booking $booking): array
    {
        $booking->loadMissing('items');
        $totals = [];

        foreach ($booking->items as $item) {
            $mappings = PackageConsumableMapping::with('inventoryItem')
                ->when($item->package_tier_id, fn ($q) => $q->where('package_tier_id', $item->package_tier_id))
                ->when(! $item->package_tier_id && $item->addon_tier_id, fn ($q) => $q->where('addon_tier_id', $item->addon_tier_id))
                ->when(! $item->package_tier_id && ! $item->addon_tier_id, fn ($q) => $q->whereRaw('1 = 0'))
                ->get();

            foreach ($mappings as $m) {
                if (! $m->inventoryItem) {
                    continue;
                }
                $id = $m->inventory_item_id;
                $req = round(((float) $m->required_quantity) * ((int) $item->quantity), 2);
                if (! isset($totals[$id])) {
                    $totals[$id] = [
                        'inventory_item_id' => $id,
                        'item_name' => $m->inventoryItem->item_name,
                        'unit_of_measure' => $m->inventoryItem->unit_of_measure,
                        'required_qty' => 0.0,
                        'current_stock' => (float) $m->inventoryItem->current_stock,
                        'deficit' => 0.0,
                    ];
                }
                $totals[$id]['required_qty'] = round($totals[$id]['required_qty'] + $req, 2);
            }
        }

        foreach ($totals as &$t) {
            $t['deficit'] = max(0.0, round($t['required_qty'] - $t['current_stock'], 2));
        }

        return array_values($totals);
    }

    public function sendBookingEmail(Booking $booking, string $subject, string $intro): bool
    {
        $email = $booking->customer?->email;
        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        try {
            $trackUrl = route('track', [
                'ref' => $booking->reference_code,
                'contact' => $email,
            ]);

            $rows = [
                ['label' => 'Reference Code', 'value' => $booking->reference_code],
                ['label' => 'Status', 'value' => $booking->status],
                ['label' => 'Event', 'value' => $booking->event_type],
                ['label' => 'Event Date', 'value' => $booking->event_date?->format('M j, Y') ?? '—'],
                ['label' => 'Venue', 'value' => $booking->event_location],
                ['label' => 'Total Price', 'value' => '₱' . number_format((float) $booking->total_price, 2)],
                ['label' => 'Amount Paid', 'value' => '₱' . number_format((float) $booking->amount_paid_total, 2)],
                ['label' => 'Balance Due', 'value' => '₱' . number_format((float) $booking->balance_due, 2)],
            ];

            Mail::to($email)->send(new BrandedNotificationMail(
                subjectLine: $subject,
                headline: $subject,
                greetingName: $booking->customer?->full_name ?: 'Valued Guest',
                introText: $intro,
                summaryRows: $rows,
                ctaLabel: 'Open Booking Tracker',
                ctaUrl: $trackUrl,
                footerNote: 'Save your reference code to track status, view QR payment channels, or upload receipts anytime.'
            ));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Failed to send booking email: ' . $e->getMessage());

            return false;
        }
    }
}
