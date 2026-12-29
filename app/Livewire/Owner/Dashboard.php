<?php

namespace App\Livewire\Owner;

use App\Models\Booking;
use App\Models\InventoryItem;
use App\Models\PaymentProof;
use App\Services\FinanceService;
use App\Services\InventoryService;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.owner', ['currentPage' => 'dashboard', 'ownerPageHeading' => 'Dashboard'])]
class Dashboard extends Component
{
    public function render(FinanceService $financeService, InventoryService $inventoryService)
    {
        $today = Carbon::today(config('app.timezone', 'Asia/Manila'));
        $monthStart = $today->copy()->startOfMonth()->toDateString();
        $monthEnd = $today->copy()->endOfMonth()->toDateString();

        $monthlyCashflow = $financeService->getCashflowSummary($monthStart, $monthEnd);
        $pendingBookingsCount = Booking::whereIn('status', ['Pending Review', 'Quote Sent'])->count();
        $upcomingEventsCount = Booking::whereBetween('event_date', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()])
            ->whereIn('status', ['Confirmed', 'Awaiting Down Payment'])
            ->count();
        $lowStockItems = InventoryItem::where('is_active', true)
            ->whereColumn('current_stock', '<=', 'reorder_threshold')
            ->orderBy('current_stock')
            ->limit(8)
            ->get();

        $upcomingEvents = Booking::with(['customer', 'items.packageTier.package'])
            ->whereBetween('event_date', [$today->toDateString(), $today->copy()->addDays(14)->toDateString()])
            ->whereIn('status', ['Confirmed', 'Awaiting Down Payment'])
            ->orderBy('event_date')
            ->limit(8)
            ->get();

        $pendingRequests = Booking::with('customer')
            ->whereIn('status', ['Pending Review', 'Quote Sent'])
            ->latest('created_at')
            ->limit(6)
            ->get();

        $pendingProofs = PaymentProof::with(['booking.customer'])
            ->where('verification_status', 'Pending')
            ->latest('uploaded_at')
            ->limit(6)
            ->get();

        $readiness = $inventoryService->checkReadiness(0, 7);
        $readinessForecast = $readiness['required_totals'];

        return view('livewire.owner.dashboard', [
            'monthlyCashflow' => $monthlyCashflow,
            'pendingBookingsCount' => $pendingBookingsCount,
            'upcomingEventsCount' => $upcomingEventsCount,
            'lowStockItems' => $lowStockItems,
            'upcomingEvents' => $upcomingEvents,
            'pendingRequests' => $pendingRequests,
            'pendingProofs' => $pendingProofs,
            'readinessForecast' => $readinessForecast,
        ]);
    }
}
