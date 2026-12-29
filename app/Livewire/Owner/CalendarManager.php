<?php

namespace App\Livewire\Owner;

use App\Models\Booking;
use App\Models\DailyCapacity;
use App\Models\SiteSetting;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.owner', ['currentPage' => 'calendar', 'ownerPageHeading' => 'Event Calendar & Capacity'])]
class CalendarManager extends Component
{
    public int $year;
    public int $month;
    public string $statusFilter = '';
    public string $selectedDate = '';

    // Capacity override modal
    public bool $showCapModal = false;
    public string $capDate = '';
    public int $capMaxEvents = 3;
    public string $capNote = '';

    public function mount(): void
    {
        $today = Carbon::today(config('app.timezone', 'Asia/Manila'));
        $this->year = $today->year;
        $this->month = $today->month;
        $this->selectedDate = $today->toDateString();
    }

    public function prevMonth(): void
    {
        $dt = Carbon::createFromDate($this->year, $this->month, 1)->subMonth();
        $this->year = $dt->year;
        $this->month = $dt->month;
    }

    public function nextMonth(): void
    {
        $dt = Carbon::createFromDate($this->year, $this->month, 1)->addMonth();
        $this->year = $dt->year;
        $this->month = $dt->month;
    }

    public function goToday(): void
    {
        $today = Carbon::today(config('app.timezone', 'Asia/Manila'));
        $this->year = $today->year;
        $this->month = $today->month;
        $this->selectedDate = $today->toDateString();
    }

    public function selectDay(string $date): void
    {
        $this->selectedDate = $date;
    }

    public function openCapacityModal(string $date): void
    {
        $defaultCap = max(1, (int) SiteSetting::current()->default_daily_capacity);
        $existing = DailyCapacity::where('calendar_date', $date)->first();
        $this->capDate = $date;
        $this->capMaxEvents = $existing ? (int) $existing->max_events : $defaultCap;
        $this->capNote = (string) ($existing?->note ?? '');
        $this->showCapModal = true;
    }

    public function saveCapacity(): void
    {
        $this->validate([
            'capDate' => ['required', 'date'],
            'capMaxEvents' => ['required', 'integer', 'min:0', 'max:20'],
            'capNote' => ['nullable', 'string', 'max:255'],
        ]);

        DailyCapacity::updateOrCreate(
            ['calendar_date' => $this->capDate],
            ['max_events' => $this->capMaxEvents, 'note' => trim($this->capNote) ?: null]
        );

        $this->showCapModal = false;
        $label = $this->capMaxEvents === 0 ? 'blocked' : "set to max {$this->capMaxEvents} event(s)";
        $this->dispatch('toast', message: "Date {$this->capDate} {$label}.", type: 'success');
    }

    public function render()
    {
        $start = Carbon::createFromDate($this->year, $this->month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();
        $defaultCap = max(1, (int) SiteSetting::current()->default_daily_capacity);

        $overrides = DailyCapacity::whereBetween('calendar_date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->keyBy(fn ($c) => $c->calendar_date->toDateString());

        $bookings = Booking::with('customer')
            ->whereBetween('event_date', [$start->toDateString(), $end->toDateString()])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderBy('event_date')
            ->get();

        $byDate = $bookings->groupBy(fn ($b) => $b->event_date->toDateString());
        $selectedDayBookings = Booking::with(['customer', 'items.packageTier.package'])
            ->whereDate('event_date', $this->selectedDate)
            ->orderBy('id')
            ->get();

        $cells = [];
        for ($i = 0; $i < $start->dayOfWeek; $i++) {
            $cells[] = null;
        }
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $iso = $d->toDateString();
            $override = $overrides->get($iso);
            $dayBookings = $byDate->get($iso, collect());
            $confirmedCount = $dayBookings->whereIn('status', ['Confirmed', 'Completed'])->count();
            $maxCap = $override ? (int) $override->max_events : $defaultCap;
            $cells[] = [
                'date' => $iso,
                'day' => $d->day,
                'max_events' => $maxCap,
                'confirmed_count' => $confirmedCount,
                'note' => $override?->note,
                'bookings' => $dayBookings,
            ];
        }

        return view('livewire.owner.calendar-manager', [
            'monthLabel' => $start->format('F Y'),
            'cells' => $cells,
            'selectedDayBookings' => $selectedDayBookings,
            'statuses' => Booking::STATUSES,
        ]);
    }
}
