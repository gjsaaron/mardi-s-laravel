<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Package;
use App\Models\SiteSetting;
use App\Services\BookingService;
use App\Services\ShowcaseDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookingService) {}

    public function show(Request $request): View
    {
        $packages = Package::with(['tiers' => fn ($q) => $q->where('is_active', true)->orderBy('pax_count')])
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $addons = Addon::with(['tiers' => fn ($q) => $q->where('is_active', true)->orderBy('price')])
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $settings = SiteSetting::current();
        $dpPercent = $settings->downPaymentPercent();
        $earliestCarbon = $this->bookingService->earliestBookableDate();
        $maxStandardPax = (int) ($packages->flatMap->tiers->max('pax_count') ?? 200);
        if ($maxStandardPax < 15) {
            $maxStandardPax = 200;
        }

        $eventTypes = array_map(
            fn (string $t) => $t === 'Other Celebration' ? 'Other' : $t,
            ShowcaseDataService::EVENT_TYPES
        );

        return view('customer.book', [
            'pageTitle' => 'Book a Grazing Table',
            'currentPage' => 'book',
            'packages' => $packages,
            'addons' => $addons,
            'eventTypes' => $eventTypes,
            'preselectedPackageId' => $request->integer('package') ?: null,
            'preselectedTierId' => $request->integer('tier') ?: null,
            'earliestDate' => $earliestCarbon->toDateString(),
            'earliestDateFormatted' => $earliestCarbon->format('M j, Y'),
            'prepLeadDays' => (int) $settings->prep_lead_days,
            'dpPercent' => $dpPercent,
            'balPercent' => max(0, 100 - $dpPercent),
            'dpRate' => (float) $settings->down_payment_rate,
            'maxStandardPax' => $maxStandardPax,
        ]);
    }

    public function availability(Request $request): JsonResponse
    {
        $year = max(2020, min(2035, (int) $request->query('year', date('Y'))));
        $month = max(1, min(12, (int) $request->query('month', date('n'))));

        return response()->json([
            'success' => true,
            'data' => [
                'year' => $year,
                'month' => $month,
                'earliest_date' => $this->bookingService->earliestBookableDate()->toDateString(),
                'days' => $this->bookingService->getMonthAvailability($year, $month),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'event_type' => ['required', 'string', 'max:100'],
            'event_date' => ['required', 'date'],
            'event_time' => ['nullable', 'string', 'max:50'],
            'event_location' => ['required', 'string', 'max:255'],
            'special_requests' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_type' => ['required', 'in:Package,Addon,Package_Tier,Addon_Tier'],
            'items.*.package_tier_id' => ['nullable', 'integer'],
            'items.*.addon_tier_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        try {
            $booking = $this->bookingService->createStandardBooking($validated);

            return response()->json([
                'success' => true,
                'message' => 'Booking request submitted successfully.',
                'data' => [
                    'reference_code' => $booking->reference_code,
                    'status' => $booking->status,
                    'event_date' => $booking->event_date?->toDateString(),
                    'total_price' => (float) $booking->total_price,
                    'track_url' => route('track', [
                        'ref' => $booking->reference_code,
                        'contact' => $booking->customer?->email ?: $booking->customer?->phone_raw,
                    ]),
                ],
            ], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 409);
        }
    }
}
