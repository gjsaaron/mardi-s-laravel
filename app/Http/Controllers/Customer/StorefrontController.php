<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Package;
use App\Services\BookingService;
use App\Services\ShowcaseDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class StorefrontController extends Controller
{
    public function __construct(private readonly BookingService $bookingService) {}

    public function home(): View
    {
        $packages = $this->formatLivePackages();
        $featuredPackages = array_slice($packages, 0, 3);

        return view('customer.home', [
            'pageTitle' => 'Home',
            'currentPage' => 'home',
            'highlights' => ShowcaseDataService::homeHighlights(),
            'featuredPackages' => $featuredPackages,
            'galleryItems' => ShowcaseDataService::galleryItems(),
            'testimonials' => ShowcaseDataService::testimonials(),
        ]);
    }

    public function packages(): View
    {
        $packages = $this->formatLivePackages();
        $addons = Addon::with(['tiers' => fn ($q) => $q->where('is_active', true)->orderBy('price')])
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $categories = collect($packages)->pluck('category')->unique()->values()->all();

        return view('customer.packages', [
            'pageTitle' => 'Our Packages',
            'currentPage' => 'tables',
            'packages' => $packages,
            'addons' => $addons,
            'categories' => $categories,
        ]);
    }

    public function packageDetails(Package $package): View
    {
        $package->load(['tiers' => fn ($q) => $q->where('is_active', true)->orderBy('pax_count')]);
        $all = Package::where('is_active', true)->orderBy('id')->pluck('id')->all();
        $index = max(0, (int) array_search($package->id, $all, true));
        $images = ShowcaseDataService::packageImages($package->name, $index);

        $addons = Addon::with(['tiers' => fn ($q) => $q->where('is_active', true)->orderBy('price')])
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        return view('customer.package-details', [
            'pageTitle' => $package->name,
            'currentPage' => 'tables',
            'package' => $package,
            'images' => $images,
            'addons' => $addons,
        ]);
    }

    public function gallery(): View
    {
        $items = ShowcaseDataService::galleryItems();
        $categories = collect($items)->pluck('category')->unique()->values()->all();

        return view('customer.gallery', [
            'pageTitle' => 'Gallery',
            'currentPage' => 'gallery',
            'galleryItems' => $items,
            'categories' => $categories,
        ]);
    }

    public function about(): View
    {
        return view('customer.about', [
            'pageTitle' => 'About Us',
            'currentPage' => 'about',
        ]);
    }

    public function contact(): View
    {
        return view('customer.contact', [
            'pageTitle' => 'Contact & FAQs',
            'currentPage' => 'contact',
            'contact' => ShowcaseDataService::contactDetails(),
            'faqs' => ShowcaseDataService::contactFaqs(),
            'eventTypes' => ShowcaseDataService::EVENT_TYPES,
            'earliestDate' => $this->bookingService->earliestBookableDate()->toDateString(),
        ]);
    }

    public function submitCustomQuote(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'event_type' => ['required', 'string', 'max:100'],
            'event_date' => ['required', 'date'],
            'event_time' => ['nullable', 'string', 'max:50'],
            'event_location' => ['required', 'string', 'max:255'],
            'custom_package_label' => ['nullable', 'string', 'max:150'],
            'custom_pax_label' => ['required', 'string', 'max:100'],
            'special_requests' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $booking = $this->bookingService->createCustomQuote($validated);

            return redirect()
                ->route('contact')
                ->with('quote_created', [
                    'reference_code' => $booking->reference_code,
                    'event_date' => $booking->event_date?->format('M j, Y'),
                    'contact' => $booking->customer?->email ?: $booking->customer?->phone_raw,
                ]);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['event_date' => $e->getMessage()]);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function formatLivePackages(): array
    {
        $packages = Package::with(['tiers' => fn ($q) => $q->where('is_active', true)->orderBy('pax_count')])
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $formatted = [];
        foreach ($packages as $idx => $pkg) {
            $tiers = $pkg->tiers;
            $minGuests = (int) ($tiers->min('pax_count') ?? 30);
            $maxGuests = (int) ($tiers->max('pax_count') ?? 100);
            $startingPrice = (float) ($tiers->min('price') ?? 0);
            $lower = strtolower($pkg->name);
            if (str_contains($lower, 'street') || str_contains($lower, 'kakanin')) {
                $category = 'Filipino Favorites';
            } elseif (str_contains($lower, 'charcuterie') || str_contains($lower, 'cheese')) {
                $category = 'Charcuterie';
            } else {
                $category = 'Signature Grazing Sets';
            }
            $images = ShowcaseDataService::packageImages($pkg->name, $idx);

            $formatted[] = [
                'id' => $pkg->id,
                'name' => $pkg->name,
                'category' => $category,
                'price' => $startingPrice,
                'min_guests' => $minGuests,
                'max_guests' => $maxGuests,
                'summary' => $pkg->description ?: 'Curated grazing spread styled fresh on-site.',
                'inclusions' => $pkg->inclusionsList(),
                'image' => $images['hero'],
                'gallery' => $images['gallery'],
                'tiers' => $tiers,
            ];
        }

        return $formatted;
    }
}
