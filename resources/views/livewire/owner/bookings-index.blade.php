<div>
    <!-- Original Mardi's Search, Filter & Manual Booking Bar -->
    <section class="owner-section-card p-3 p-md-4 mb-4" aria-label="Search and filter bookings">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h5 mb-0">Filter &amp; Manage Bookings</h2>
            <button type="button" wire:click="openManualModal" class="btn btn-brand btn-sm-touch text-nowrap">
                <i class="bi bi-plus-circle" aria-hidden="true"></i>
                <span>Add Manual Booking</span>
            </button>
        </div>

        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="bookingsSearchInput" class="form-label">Search Bookings</label>
                <input type="search"
                       id="bookingsSearchInput"
                       wire:model.live.debounce.300ms="search"
                       class="form-control"
                       placeholder="Reference #, event type, customer, or venue...">
            </div>
            <div class="col-6 col-md-3">
                <label for="bookingsStatusFilter" class="form-label">Filter by Status</label>
                <select id="bookingsStatusFilter" wire:model.live="statusFilter" class="form-select">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}">{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="bookingsDateFrom" class="form-label">Event From</label>
                <input type="date" id="bookingsDateFrom" wire:model.live="dateFrom" class="form-control">
            </div>
            <div class="col-6 col-md-2">
                <label for="bookingsDateTo" class="form-label">Event To</label>
                <input type="date" id="bookingsDateTo" wire:model.live="dateTo" class="form-control">
            </div>
            <div class="col-6 col-md-1 d-grid">
                <button type="button" wire:click="resetFilters" class="btn btn-brand-outline btn-sm-touch" title="Clear filters">
                    Reset
                </button>
            </div>
        </div>
    </section>

    <!-- Original Mardi's Brand Bookings Table -->
    <div class="brand-table-wrap">
        <table class="table table-striped brand-table mb-0">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Event &amp; Customer</th>
                    <th>Event Date &amp; Source</th>
                    <th>Total / Balance</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bookings as $b)
                    @php
                        $badgeMeta = match ($b->status) {
                            'Confirmed' => ['class' => 'status-badge--confirmed', 'icon' => 'bi-check-circle'],
                            'Completed' => ['class' => 'status-badge--completed', 'icon' => 'bi-award'],
                            'Awaiting Down Payment' => ['class' => 'status-badge--awaiting-payment', 'icon' => 'bi-wallet2'],
                            'Quote Sent' => ['class' => 'status-badge--for-follow-up', 'icon' => 'bi-chat-dots'],
                            'Cancelled', 'Rejected' => ['class' => 'status-badge--cancelled', 'icon' => 'bi-x-circle'],
                            default => ['class' => 'status-badge--pending', 'icon' => 'bi-hourglass-split'],
                        };
                    @endphp
                    <tr>
                        <td class="text-nowrap">
                            <a href="{{ route('owner.bookings.show', $b->id) }}" class="fw-bold font-monospace text-chocolate text-decoration-none">
                                {{ $b->reference_code }}
                            </a>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $b->event_type }} &middot; {{ $b->customer?->full_name }}</div>
                            <div class="small text-muted-brand">
                                {{ $b->customer?->phone_raw }} &middot; {{ \Illuminate\Support\Str::limit($b->event_location, 42) }}
                            </div>
                        </td>
                        <td class="text-nowrap">
                            <div class="fw-semibold">{{ $b->event_date?->format('M j, Y') }} {{ $b->event_time ? '· ' . $b->event_time : '' }}</div>
                            <div class="small text-muted-brand">{{ str_replace('_', ' ', $b->booking_source) }}</div>
                        </td>
                        <td>
                            <div class="fw-bold text-chocolate">₱{{ number_format((float) $b->total_price, 2) }}</div>
                            <div class="small text-muted-brand">
                                @if((float) $b->balance_due <= 0)
                                    <span class="text-success fw-semibold">Fully Paid</span>
                                @else
                                    Bal: ₱{{ number_format((float) $b->balance_due, 2) }}
                                @endif
                            </div>
                        </td>
                        <td>
                            <span class="badge rounded-pill status-badge {{ $badgeMeta['class'] }}">
                                <i class="bi {{ $badgeMeta['icon'] }}" aria-hidden="true"></i>
                                <span>{{ $b->status }}</span>
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('owner.bookings.show', $b->id) }}" class="btn btn-brand-outline btn-sm-touch text-nowrap">
                                View Details
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <div class="state-panel-icon mx-auto mb-2"><i class="bi bi-journal-x"></i></div>
                            <div class="fw-semibold">No Matching Bookings</div>
                            <div class="small text-muted-brand">No bookings match your current search or status filter.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <div class="small text-muted-brand">
            Showing {{ $bookings->count() }} of {{ $bookings->total() }} booking(s)
        </div>
        <div>{{ $bookings->links() }}</div>
    </div>

    <!-- Manual Walk-In / Messenger Booking Modal -->
    @if($showManualModal)
        <div class="modal fade show d-block brand-modal" tabindex="-1" style="background: rgba(56,39,25,0.45);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h5 mb-0">Add Manual Walk-In / Messenger Booking</h2>
                        <button type="button" class="btn-close" wire:click="$set('showManualModal', false)" aria-label="Close"></button>
                    </div>
                    <form wire:submit="saveManualBooking">
                        <div class="modal-body d-flex flex-column gap-3">
                            @if($errors->any())
                                <div class="alert alert-danger small rounded-3 mb-0">{{ $errors->first() }}</div>
                            @endif
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <label class="form-label small mb-1">Client Full Name *</label>
                                    <input type="text" wire:model="mFullName" class="form-control form-control-sm" placeholder="e.g. Maria Santos" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small mb-1">Mobile Number *</label>
                                    <input type="tel" wire:model="mPhone" class="form-control form-control-sm" placeholder="09171234567" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small mb-1">Email (Optional)</label>
                                    <input type="email" wire:model="mEmail" class="form-control form-control-sm" placeholder="client@example.com">
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <label class="form-label small mb-1">Event Type *</label>
                                    <select wire:model="mEventType" class="form-select form-select-sm">
                                        @foreach($eventTypes as $et)
                                            <option value="{{ $et }}">{{ $et }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small mb-1">Event Date *</label>
                                    <input type="date" wire:model="mEventDate" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small mb-1">Time</label>
                                    <input type="text" wire:model="mEventTime" class="form-control form-control-sm" placeholder="3:00 PM">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small mb-1">Status</label>
                                    <select wire:model="mStatus" class="form-select form-select-sm">
                                        <option value="Confirmed">Confirmed</option>
                                        <option value="Awaiting Down Payment">Awaiting Down Payment</option>
                                        <option value="Pending Review">Pending Review</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="form-label small mb-1">Event Venue &amp; City *</label>
                                <input type="text" wire:model="mEventLocation" class="form-control form-control-sm" required>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">Package Tier (auto-fills price)</label>
                                    <select wire:model.live="mPackageTierId" class="form-select form-select-sm">
                                        <option value="">-- Custom / Other --</option>
                                        @foreach($tiers as $t)
                                            <option value="{{ $t->id }}">{{ $t->package?->name }} — {{ $t->pax_count }} pax (₱{{ number_format((float) $t->price, 0) }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">Custom Package Label (if no tier)</label>
                                    <input type="text" wire:model="mCustomLabel" class="form-control form-control-sm" placeholder="e.g., Custom Grazing Spread">
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">Total Agreed Price (₱) *</label>
                                    <input type="number" step="0.01" min="0" wire:model="mTotalPrice" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">Down Payment Received (₱)</label>
                                    <input type="number" step="0.01" min="0" wire:model="mDownPayment" class="form-control form-control-sm">
                                </div>
                            </div>
                            <div>
                                <label class="form-label small mb-1">Special Requests / Notes</label>
                                <textarea wire:model="mSpecialRequests" rows="2" class="form-control form-control-sm"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-brand-outline btn-sm-touch" wire:click="$set('showManualModal', false)">Cancel</button>
                            <button type="submit" class="btn btn-brand btn-sm-touch">Save Manual Booking</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
