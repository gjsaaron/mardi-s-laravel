<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class TrackController extends Controller
{
    public function __construct(private readonly BookingService $bookingService) {}

    public function show(Request $request): View
    {
        $ref = trim((string) $request->query('ref', ''));
        $contact = trim((string) $request->query('contact', ''));
        $booking = null;
        $searched = false;

        if ($ref !== '' && $contact !== '') {
            $searched = true;
            $booking = $this->bookingService->trackBooking($ref, $contact);
        }

        return view('customer.track', [
            'pageTitle' => 'Track Your Booking',
            'currentPage' => 'track',
            'ref' => $ref,
            'contact' => $contact,
            'booking' => $booking,
            'searched' => $searched,
            'settings' => SiteSetting::current(),
        ]);
    }

    public function uploadReceipt(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reference_code' => ['required', 'string', 'max:40'],
            'contact' => ['required', 'string', 'max:150'],
            'payment_stage' => ['required', 'in:Down_Payment,Full_Balance'],
            'amount_claimed' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'receipt_image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $booking = $this->bookingService->trackBooking($validated['reference_code'], $validated['contact']);
        if (! $booking) {
            return redirect()
                ->route('track', ['ref' => $validated['reference_code'], 'contact' => $validated['contact']])
                ->withErrors(['receipt_image' => 'We could not verify that booking reference and contact combination.']);
        }

        try {
            $this->bookingService->uploadPaymentProof(
                $booking,
                $request->file('receipt_image'),
                $validated['payment_stage'],
                (float) $validated['amount_claimed'],
                $validated['reference_number'] ?? null
            );

            return redirect()
                ->route('track', ['ref' => $booking->reference_code, 'contact' => $validated['contact']])
                ->with('tracker_success', 'Payment receipt uploaded! Our team will verify it shortly.');
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('track', ['ref' => $booking->reference_code, 'contact' => $validated['contact']])
                ->withErrors(['receipt_image' => $e->getMessage()]);
        }
    }

    public function emailReceipt(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reference_code' => ['required', 'string', 'max:40'],
            'contact' => ['required', 'string', 'max:150'],
        ]);

        $booking = $this->bookingService->trackBooking($validated['reference_code'], $validated['contact']);
        if (! $booking) {
            return back()->withErrors(['lookup' => 'Booking could not be found.']);
        }

        if (! $booking->customer?->email) {
            return redirect()
                ->route('track', ['ref' => $booking->reference_code, 'contact' => $validated['contact']])
                ->withErrors(['receipt_email' => 'No email address is on file for this booking.']);
        }

        $this->bookingService->sendBookingEmail(
            $booking,
            "Official Payment Summary ({$booking->reference_code})",
            "Here is your requested payment receipt summary for {$booking->event_type} on {$booking->event_date?->format('M j, Y')}."
        );

        return redirect()
            ->route('track', ['ref' => $booking->reference_code, 'contact' => $validated['contact']])
            ->with('tracker_success', 'Your digital payment summary has been sent to ' . $booking->customer->email . '.');
    }
}
