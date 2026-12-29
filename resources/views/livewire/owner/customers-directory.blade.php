<div>
    <div class="card brand-card rounded-4 shadow-sm p-3 p-md-4 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-md-6">
                <input type="search" wire:model.live.debounce.300ms="search" class="form-control" placeholder="Search customer name, phone, or email...">
            </div>
            <div class="col-md-6 d-flex align-items-center gap-3">
                <div class="form-check">
                    <input id="custRepeatOnly" type="checkbox" wire:model.live="repeatOnly" class="form-check-input">
                    <label for="custRepeatOnly" class="form-check-label small fw-medium">Repeat Clients Only (2+ bookings)</label>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        @forelse($customers as $c)
            <div class="col-md-6 col-xl-4">
                <div class="card brand-card rounded-4 shadow-sm p-4 h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <h2 class="h5 mb-0">{{ $c->full_name }}</h2>
                            <div class="small text-muted-brand">{{ $c->phone_raw }}</div>
                            @if($c->email)<div class="small text-muted-brand">{{ $c->email }}</div>@endif
                        </div>
                        @if($c->is_repeat_customer)
                            <span class="badge rounded-pill text-bg-warning">Repeat</span>
                        @endif
                    </div>

                    <div class="row g-2 text-center my-2 small">
                        <div class="col-6">
                            <div class="p-2 rounded-3 bg-light border">
                                <div class="text-muted-brand">Bookings</div>
                                <div class="fw-bold">{{ $c->total_bookings_count }}</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 rounded-3 bg-light border">
                                <div class="text-muted-brand">Paid Spend</div>
                                <div class="fw-bold">₱{{ number_format((float) ($c->lifetime_spend ?? 0), 0) }}</div>
                            </div>
                        </div>
                    </div>

                    @if($c->loyaltyCard)
                        <div class="small bg-success-subtle text-success rounded-3 px-3 py-2 mb-3 d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-qr-code me-1"></i>{{ $c->loyaltyCard->current_stamps }} stamps &middot; {{ $c->loyaltyCard->rewards_available }} reward(s)</span>
                            <a href="{{ route('owner.loyalty', ['code' => $c->loyaltyCard->card_code]) }}" wire:navigate class="fw-semibold text-success text-decoration-none">Scan &rarr;</a>
                        </div>
                    @endif

                    <button type="button" wire:click="$set('selectedCustomerId', {{ $c->id }})" class="btn btn-brand-outline btn-sm mt-auto w-100">
                        View Booking History
                    </button>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card brand-card rounded-4 shadow-sm p-5 text-center text-muted-brand">No customers match your search.</div>
            </div>
        @endforelse
    </div>

    @if($customers->hasPages())
        <div>{{ $customers->links() }}</div>
    @endif

    @if($selectedCustomer)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.45);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content rounded-4 border-0">
                    <div class="modal-header">
                        <div>
                            <h2 class="modal-title h5 mb-0">{{ $selectedCustomer->full_name }}</h2>
                            <div class="small text-muted-brand">{{ $selectedCustomer->phone_raw }} @if($selectedCustomer->email) &middot; {{ $selectedCustomer->email }} @endif</div>
                        </div>
                        <button type="button" class="btn-close" wire:click="$set('selectedCustomerId', null)"></button>
                    </div>
                    <div class="modal-body">
                        @if($selectedCustomer->loyaltyCard)
                            <div class="alert alert-success small d-flex justify-content-between align-items-center">
                                <span>Loyalty Card <strong>{{ $selectedCustomer->loyaltyCard->card_code }}</strong>: {{ $selectedCustomer->loyaltyCard->current_stamps }} stamps, {{ $selectedCustomer->loyaltyCard->rewards_available }} reward(s) ready.</span>
                                <a href="{{ route('owner.loyalty', ['code' => $selectedCustomer->loyaltyCard->card_code]) }}" wire:navigate class="btn btn-brand btn-sm">Open in Scanner</a>
                            </div>
                        @endif
                        <div class="list-group list-group-flush small">
                            @forelse($selectedCustomer->bookings as $b)
                                <a href="{{ route('owner.bookings.show', $b->id) }}" wire:navigate class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong class="font-monospace">{{ $b->reference_code }}</strong> &middot; {{ $b->event_type }}
                                        <div class="text-muted-brand">{{ $b->event_date?->format('M j, Y') }} &middot; {{ $b->event_location }}</div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge {{ in_array($b->status, ['Confirmed', 'Completed']) ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $b->status }}</span>
                                        <div class="fw-bold">₱{{ number_format((float) $b->total_price, 0) }}</div>
                                    </div>
                                </a>
                            @empty
                                <div class="text-muted-brand py-3">No bookings recorded yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
