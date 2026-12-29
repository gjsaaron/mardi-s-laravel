<?php

namespace App\Livewire\Owner;

use App\Models\Booking;
use App\Models\PackageTier;
use App\Services\BookingService;
use App\Services\ShowcaseDataService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('layouts.owner', ['currentPage' => 'bookings', 'ownerPageHeading' => 'Bookings'])]
class BookingsIndex extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';
    public string $statusFilter = '';
    public string $dateFrom = '';
    public string $dateTo = '';

    // Manual booking modal state
    public bool $showManualModal = false;
    public string $mFullName = '';
    public string $mPhone = '';
    public string $mEmail = '';
    public string $mEventType = 'Wedding';
    public string $mEventDate = '';
    public string $mEventTime = '';
    public string $mEventLocation = '';
    public string $mStatus = 'Confirmed';
    public ?int $mPackageTierId = null;
    public string $mCustomLabel = '';
    public string $mTotalPrice = '';
    public string $mDownPayment = '0';
    public string $mSpecialRequests = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    public function updatedMPackageTierId($val): void
    {
        if ($val) {
            $tier = PackageTier::find((int) $val);
            if ($tier) {
                $this->mTotalPrice = (string) (float) $tier->price;
            }
        }
    }

    public function openManualModal(): void
    {
        $this->reset([
            'mFullName', 'mPhone', 'mEmail', 'mEventTime', 'mEventLocation',
            'mPackageTierId', 'mCustomLabel', 'mTotalPrice', 'mSpecialRequests',
        ]);
        $this->mEventType = 'Wedding';
        $this->mEventDate = now()->addDays(7)->toDateString();
        $this->mStatus = 'Confirmed';
        $this->mDownPayment = '0';
        $this->resetValidation();
        $this->showManualModal = true;
    }

    public function saveManualBooking(BookingService $bookingService): void
    {
        $this->validate([
            'mFullName' => ['required', 'string', 'max:150'],
            'mPhone' => ['required', 'string', 'max:40'],
            'mEmail' => ['nullable', 'email', 'max:150'],
            'mEventType' => ['required', 'string', 'max:100'],
            'mEventDate' => ['required', 'date'],
            'mEventLocation' => ['required', 'string', 'max:255'],
            'mTotalPrice' => ['required', 'numeric', 'min:0'],
            'mDownPayment' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $items = [];
            if ($this->mPackageTierId) {
                $tier = PackageTier::find($this->mPackageTierId);
                if ($tier) {
                    $items[] = [
                        'item_type' => 'Package',
                        'package_tier_id' => $tier->id,
                        'quantity' => 1,
                        'unit_price' => (float) $this->mTotalPrice,
                    ];
                }
            } elseif (trim($this->mCustomLabel) !== '') {
                $items[] = [
                    'item_type' => 'Custom',
                    'custom_label' => trim($this->mCustomLabel),
                    'quantity' => 1,
                    'unit_price' => (float) $this->mTotalPrice,
                ];
            }

            $booking = $bookingService->createManualBooking([
                'full_name' => $this->mFullName,
                'phone' => $this->mPhone,
                'email' => $this->mEmail ?: null,
                'event_type' => $this->mEventType,
                'event_date' => $this->mEventDate,
                'event_time' => $this->mEventTime ?: null,
                'event_location' => $this->mEventLocation,
                'status' => $this->mStatus,
                'total_price' => (float) $this->mTotalPrice,
                'down_payment_verified' => (float) ($this->mDownPayment ?: 0),
                'special_requests' => $this->mSpecialRequests ?: null,
                'items' => $items,
            ], (int) auth()->id());

            $this->showManualModal = false;
            $this->dispatch('toast', message: "Manual booking {$booking->reference_code} created!", type: 'success');
        } catch (Throwable $e) {
            $this->addError('mFullName', $e->getMessage());
        }
    }

    public function render()
    {
        $bookings = Booking::with(['customer', 'items.packageTier.package'])
            ->when(trim($this->search) !== '', function ($q): void {
                $needle = '%' . strtolower(trim($this->search)) . '%';
                $q->where(function ($inner) use ($needle): void {
                    $inner->whereRaw('LOWER(reference_code) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(event_type) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(event_location) LIKE ?', [$needle])
                        ->orWhereHas('customer', fn ($c) => $c->whereRaw('LOWER(full_name) LIKE ?', [$needle])
                            ->orWhere('phone_normalized', 'like', $needle));
                });
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->dateFrom !== '', fn ($q) => $q->whereDate('event_date', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($q) => $q->whereDate('event_date', '<=', $this->dateTo))
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->paginate(12);

        $tiers = PackageTier::with('package')->where('is_active', true)->orderBy('package_id')->orderBy('pax_count')->get();

        return view('livewire.owner.bookings-index', [
            'bookings' => $bookings,
            'statuses' => Booking::STATUSES,
            'tiers' => $tiers,
            'eventTypes' => ShowcaseDataService::EVENT_TYPES,
        ]);
    }
}
