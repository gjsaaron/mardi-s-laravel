<div>
    <!-- Filter & Action Toolbar -->
    <div class="card brand-card rounded-4 shadow-sm p-3 p-md-4 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-6 col-xl-3">
                <label class="form-label small fw-medium mb-1">Search</label>
                <input type="search" wire:model.live.debounce.300ms="search" class="form-control" placeholder="Ref code, client, phone, venue...">
            </div>
            <div class="col-md-6 col-xl-2">
                <label class="form-label small fw-medium mb-1">Status</label>
                <select wire:model.live="statusFilter" class="form-select">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}">{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-xl-2">
                <label class="form-label small fw-medium mb-1">From Date</label>
                <input type="date" wire:model.live="dateFrom" class="form-control">
            </div>
            <div class="col-sm-6 col-xl-2">
                <label class="form-label small fw-medium mb-1">To Date</label>
                <input type="date" wire:model.live="dateTo" class="form-control">
            </div>
            <div class="col-12 col-xl-3">
                <button type="button" wire:click="openManualModal" class="btn btn-brand w-100 text-nowrap">
                    <i class="bi bi-plus-lg me-1"></i>Manual Booking
                </button>
            </div>
        </div>
    </div>

    <!-- Bookings Table -->
    <div class="card brand-card rounded-4 shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Ref &amp; Source</th>
                        <th>Client</th>
                        <th>Event Date &amp; Venue</th>
                        <th>Status</th>
                        <th class="text-end">Total / Paid</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $b)
                        <tr>
                            <td>
                                <a href="{{ route('owner.bookings.show', $b->id) }}" class="fw-bold font-monospace text-decoration-none">{{ $b->reference_code }}</a>
                                <div class="text-muted-brand" style="font-size: 11px;">{{ str_replace('_', ' ', $b->booking_source) }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $b->customer?->full_name }}</div>
                                <div class="text-muted-brand">{{ $b->customer?->phone_raw }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $b->event_date?->format('M j, Y') }} {{ $b->event_time ? '· ' . $b->event_time : '' }}</div>
                                <div class="text-muted-brand">{{ $b->event_type }} &middot; {{ \Illuminate\Support\Str::limit($b->event_location, 42) }}</div>
                            </td>
                            <td>
                                <span class="badge rounded-pill
                                    @if(in_array($b->status, ['Confirmed', 'Completed'])) text-bg-success
                                    @elseif(in_array($b->status, ['Cancelled', 'Rejected'])) text-bg-danger
                                    @else text-bg-warning @endif">
                                    {{ $b->status }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="fw-bold">₱{{ number_format((float) $b->total_price, 2) }}</div>
                                <div class="text-muted-brand">Paid: ₱{{ number_format((float) $b->amount_paid_total, 2) }}</div>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('owner.bookings.show', $b->id) }}" class="btn btn-brand-outline btn-sm">Manage</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted-brand py-5">No bookings match your current filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($bookings->hasPages())
            <div class="p-3 border-top">{{ $bookings->links() }}</div>
        @endif
    </div>

    <!-- Manual Booking Modal -->
    @if($showManualModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.45);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content rounded-4 border-0">
                    <div class="modal-header">
                        <h2 class="modal-title h5">Create Manual / Walk-In Booking</h2>
                        <button type="button" class="btn-close" wire:click="$set('showManualModal', false)" aria-label="Close"></button>
                    </div>
                    <form wire:submit="saveManualBooking">
                        <div class="modal-body">
                            @if($errors->any())
                                <div class="alert alert-danger small rounded-3">{{ $errors->first() }}</div>
                            @endif
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-medium">Client Full Name *</label>
                                    <input type="text" wire:model="mFullName" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-medium">Philippine Mobile *</label>
                                    <input type="tel" wire:model="mPhone" class="form-control" placeholder="09XX..." required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-medium">Email (optional)</label>
                                    <input type="email" wire:model="mEmail" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-medium">Event Type *</label>
                                    <select wire:model="mEventType" class="form-select">
                                        @foreach($eventTypes as $et)
                                            <option value="{{ $et }}">{{ $et }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-medium">Event Date *</label>
                                    <input type="date" wire:model="mEventDate" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-medium">Event Time</label>
                                    <input type="text" wire:model="mEventTime" class="form-control" placeholder="3:00 PM">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-medium">Initial Status</label>
                                    <select wire:model="mStatus" class="form-select">
                                        <option value="Confirmed">Confirmed</option>
                                        <option value="Awaiting Down Payment">Awaiting Down Payment</option>
                                        <option value="Pending Review">Pending Review</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-medium">Venue / Location *</label>
                                    <input type="text" wire:model="mEventLocation" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-medium">Standard Package Tier (auto-fills total)</label>
                                    <select wire:model.live="mPackageTierId" class="form-select">
                                        <option value="">-- Custom / Other --</option>
                                        @foreach($tiers as $t)
                                            <option value="{{ $t->id }}">{{ $t->package?->name }} — {{ $t->pax_count }} pax (₱{{ number_format((float) $t->price, 0) }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-medium">Custom Item Label (if no tier)</label>
                                    <input type="text" wire:model="mCustomLabel" class="form-control" placeholder="e.g., Custom Grazing Spread">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-medium">Total Agreed Price (₱) *</label>
                                    <input type="number" step="0.01" min="0" wire:model="mTotalPrice" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-medium">Down Payment Received Now (₱)</label>
                                    <input type="number" step="0.01" min="0" wire:model="mDownPayment" class="form-control">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-medium">Special Requests / Notes</label>
                                    <textarea wire:model="mSpecialRequests" rows="2" class="form-control"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-brand-outline" wire:click="$set('showManualModal', false)">Cancel</button>
                            <button type="submit" class="btn btn-brand">Save Manual Booking</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
