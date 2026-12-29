<div>
    <div class="card brand-card rounded-4 shadow-sm p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <button type="button" wire:click="prevMonth" class="btn btn-brand-outline btn-sm"><i class="bi bi-chevron-left"></i></button>
                <h2 class="h4 mb-0 px-2">{{ $monthLabel }}</h2>
                <button type="button" wire:click="nextMonth" class="btn btn-brand-outline btn-sm"><i class="bi bi-chevron-right"></i></button>
                <button type="button" wire:click="goToday" class="btn btn-brand-outline btn-sm ms-2">Today</button>
            </div>
            <div class="d-flex align-items-center gap-2">
                <select wire:model.live="statusFilter" class="form-select form-select-sm" style="width: 190px;">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}">{{ $st }}</option>
                    @endforeach
                </select>
                <button type="button" wire:click="openCapacityModal('{{ $selectedDate }}')" class="btn btn-brand btn-sm">
                    <i class="bi bi-sliders me-1"></i>Block / Set Capacity
                </button>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card brand-card rounded-4 shadow-sm p-3">
                <div class="d-grid gap-1 text-center small fw-semibold text-muted-brand mb-2" style="grid-template-columns: repeat(7, 1fr);">
                    <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
                </div>
                <div class="d-grid gap-1" style="grid-template-columns: repeat(7, 1fr);">
                    @foreach($cells as $cell)
                        @if($cell === null)
                            <div class="p-2"></div>
                        @else
                            <div wire:click="selectDay('{{ $cell['date'] }}')"
                                 class="border rounded-3 p-2 {{ $selectedDate === $cell['date'] ? 'border-dark bg-warning-subtle' : ($cell['max_events'] === 0 ? 'bg-danger-subtle' : 'bg-white') }}"
                                 style="min-height: 82px; cursor: pointer;">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold small">{{ $cell['day'] }}</span>
                                    <span class="badge {{ $cell['max_events'] === 0 ? 'text-bg-danger' : 'text-bg-light border text-dark' }}" style="font-size: 10px;">
                                        {{ $cell['max_events'] === 0 ? 'Blocked' : $cell['confirmed_count'] . '/' . $cell['max_events'] }}
                                    </span>
                                </div>
                                @foreach($cell['bookings']->take(2) as $ev)
                                    <div class="text-truncate rounded px-1 mb-1 {{ in_array($ev->status, ['Confirmed', 'Completed']) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-dark' }}" style="font-size: 10px;">
                                        {{ $ev->customer?->full_name }}
                                    </div>
                                @endforeach
                                @if($cell['bookings']->count() > 2)
                                    <div class="text-muted-brand" style="font-size: 10px;">+{{ $cell['bookings']->count() - 2 }} more</div>
                                @endif
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Selected Day Panel -->
        <div class="col-lg-4">
            <div class="card brand-card rounded-4 shadow-sm p-4">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <h3 class="h5 mb-0">{{ \Carbon\Carbon::parse($selectedDate)->format('M j, Y') }}</h3>
                    <button type="button" wire:click="openCapacityModal('{{ $selectedDate }}')" class="btn btn-brand-outline btn-sm text-nowrap">
                        Edit Slot Limit
                    </button>
                </div>
                @forelse($selectedDayBookings as $b)
                    <a href="{{ route('owner.bookings.show', $b->id) }}" wire:navigate class="d-block border rounded-3 p-3 mb-2 text-decoration-none text-dark bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong class="font-monospace small">{{ $b->reference_code }}</strong>
                            <span class="badge {{ in_array($b->status, ['Confirmed', 'Completed']) ? 'text-bg-success' : 'text-bg-warning' }}">{{ $b->status }}</span>
                        </div>
                        <div class="fw-semibold small">{{ $b->customer?->full_name }}</div>
                        <div class="small text-muted-brand">{{ $b->event_type }} &middot; {{ $b->event_time ?: 'Time TBD' }}</div>
                    </a>
                @empty
                    <p class="small text-muted-brand mb-0">No events scheduled on this date.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Capacity Override Modal -->
    @if($showCapModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.45);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0">
                    <div class="modal-header">
                        <h2 class="modal-title h5">Set Daily Capacity &mdash; {{ $capDate }}</h2>
                        <button type="button" class="btn-close" wire:click="$set('showCapModal', false)"></button>
                    </div>
                    <form wire:submit="saveCapacity">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label small fw-medium">Maximum Events Allowed (0 = Block Date)</label>
                                <input type="number" min="0" max="20" wire:model="capMaxEvents" class="form-control" required>
                            </div>
                            <div>
                                <label class="form-label small fw-medium">Reason / Note (optional)</label>
                                <input type="text" wire:model="capNote" class="form-control" placeholder="e.g., Holiday, Full-day wedding buyout">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-brand-outline" wire:click="$set('showCapModal', false)">Cancel</button>
                            <button type="submit" class="btn btn-brand">Save Capacity</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
