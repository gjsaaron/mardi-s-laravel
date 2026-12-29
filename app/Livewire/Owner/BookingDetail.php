<?php

namespace App\Livewire\Owner;

use App\Models\Booking;
use App\Models\PaymentProof;
use App\Services\BookingService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('layouts.owner', ['currentPage' => 'bookings', 'ownerPageHeading' => 'Booking Details'])]
class BookingDetail extends Component
{
    public Booking $booking;

    public string $activeTab = 'overview';

    // Action forms
    public string $quoteTotal = '';
    public string $quoteNotes = '';
    public string $newEventDate = '';
    public string $newEventTime = '';
    public string $rejectReason = '';
    public string $cancelRefund = '0';

    // Proof preview & verification modal
    public ?int $previewProofId = null;
    public string $verifyAmount = '';
    public string $proofRejectReason = '';

    public function mount(Booking $booking): void
    {
        $this->booking = $booking->load(['customer.loyaltyCard', 'items.packageTier.package', 'items.addonTier.addon', 'paymentProofs']);
        $this->quoteTotal = (string) (float) $booking->total_price;
        $this->quoteNotes = (string) ($booking->promo_notes ?? '');
        $this->newEventDate = $booking->event_date?->toDateString() ?? '';
        $this->newEventTime = (string) ($booking->event_time ?? '');
    }

    public function openProof(int $proofId): void
    {
        $proof = PaymentProof::where('id', $proofId)->where('booking_id', $this->booking->id)->first();
        if (! $proof) {
            return;
        }
        $this->previewProofId = $proof->id;
        $this->verifyAmount = (string) (float) $proof->amount_claimed;
        $this->proofRejectReason = '';
    }

    public function performAction(string $action, BookingService $bookingService): void
    {
        $payload = match ($action) {
            'set_quote' => ['total_price' => (float) $this->quoteTotal, 'promo_notes' => $this->quoteNotes],
            'reschedule' => ['new_event_date' => $this->newEventDate, 'new_event_time' => $this->newEventTime],
            'reject' => ['rejection_reason' => $this->rejectReason],
            'cancel' => ['refund_amount' => (float) ($this->cancelRefund ?: 0)],
            'verify_payment' => ['proof_id' => $this->previewProofId, 'verified_amount' => (float) $this->verifyAmount],
            'reject_payment' => ['proof_id' => $this->previewProofId, 'rejection_reason' => $this->proofRejectReason],
            default => [],
        };

        try {
            $this->booking = $bookingService->transitionStatus($this->booking, $action, $payload, (int) auth()->id());
            $this->booking->load(['customer.loyaltyCard', 'items.packageTier.package', 'items.addonTier.addon', 'paymentProofs']);
            $this->previewProofId = null;
            $this->dispatch('toast', message: 'Booking updated (' . str_replace('_', ' ', $action) . ').', type: 'success');
        } catch (Throwable $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'danger');
        }
    }

    public function render(BookingService $bookingService)
    {
        $requirements = $bookingService->calculateConsumableRequirements($this->booking);
        $previewProof = $this->previewProofId
            ? $this->booking->paymentProofs->firstWhere('id', $this->previewProofId)
            : null;

        return view('livewire.owner.booking-detail', [
            'requirements' => $requirements,
            'previewProof' => $previewProof,
        ]);
    }
}
