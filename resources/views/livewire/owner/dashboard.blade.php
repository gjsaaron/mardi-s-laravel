<div>
    <!-- KPI Row -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card brand-card rounded-4 shadow-sm p-4 h-100">
                <div class="small text-muted-brand mb-1">This Month&rsquo;s Revenue</div>
                <div class="fs-3 fw-bold text-primary-brand">₱{{ number_format($monthlyCashflow['money_in'], 2) }}</div>
                <div class="small text-muted-brand mt-1">Net: ₱{{ number_format($monthlyCashflow['net_profit'], 2) }}</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card brand-card rounded-4 shadow-sm p-4 h-100">
                <div class="small text-muted-brand mb-1">Pending Inquiries</div>
                <div class="fs-3 fw-bold">{{ $pendingBookingsCount }}</div>
                <a href="{{ route('owner.bookings') }}" wire:navigate class="small text-decoration-none mt-1 d-inline-block">Review queue &rarr;</a>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card brand-card rounded-4 shadow-sm p-4 h-100">
                <div class="small text-muted-brand mb-1">Upcoming (Next 7 Days)</div>
                <div class="fs-3 fw-bold text-success">{{ $upcomingEventsCount }}</div>
                <a href="{{ route('owner.calendar') }}" wire:navigate class="small text-decoration-none mt-1 d-inline-block">Open calendar &rarr;</a>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card brand-card rounded-4 shadow-sm p-4 h-100">
                <div class="small text-muted-brand mb-1">Low-Stock Consumables</div>
                <div class="fs-3 fw-bold {{ $lowStockItems->isNotEmpty() ? 'text-danger' : 'text-success' }}">{{ $lowStockItems->count() }}</div>
                <a href="{{ route('owner.inventory') }}" wire:navigate class="small text-decoration-none mt-1 d-inline-block">Manage stock &rarr;</a>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Upcoming Schedule -->
        <div class="col-lg-7">
            <div class="card brand-card rounded-4 shadow-sm p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 mb-0">Upcoming Events (Next 14 Days)</h2>
                    <a href="{{ route('owner.bookings') }}" wire:navigate class="btn btn-brand-outline btn-sm">All Bookings</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle small mb-0">
                        <thead class="table-light">
                            <tr><th>Date</th><th>Client &amp; Event</th><th>Status</th><th class="text-end">Balance</th></tr>
                        </thead>
                        <tbody>
                            @forelse($upcomingEvents as $b)
                                <tr>
                                    <td class="fw-semibold text-nowrap">{{ $b->event_date?->format('M j') }}</td>
                                    <td>
                                        <a href="{{ route('owner.bookings.show', $b->id) }}" wire:navigate class="fw-semibold text-decoration-none">{{ $b->customer?->full_name }}</a>
                                        <div class="text-muted-brand">{{ $b->event_type }} &middot; {{ $b->reference_code }}</div>
                                    </td>
                                    <td><span class="badge {{ $b->status === 'Confirmed' ? 'text-bg-success' : 'text-bg-warning' }}">{{ $b->status }}</span></td>
                                    <td class="text-end fw-semibold">₱{{ number_format((float) $b->balance_due, 0) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted-brand py-4">No events scheduled in the next 14 days.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pending Inquiries & Proofs -->
            <div class="card brand-card rounded-4 shadow-sm p-4">
                <h2 class="h5 mb-3">Action Queue: Inquiries &amp; Payment Proofs</h2>
                @if($pendingProofs->isNotEmpty())
                    <div class="small fw-semibold text-uppercase text-muted-brand mb-2">Receipts Awaiting Verification</div>
                    <div class="list-group mb-3">
                        @foreach($pendingProofs as $proof)
                            <a href="{{ route('owner.bookings.show', $proof->booking_id) }}" wire:navigate class="list-group-item list-group-item-action d-flex justify-content-between align-items-center small">
                                <div>
                                    <strong>{{ $proof->booking?->reference_code }}</strong> &middot; {{ $proof->booking?->customer?->full_name }}
                                    <div class="text-muted-brand">{{ str_replace('_', ' ', $proof->payment_stage) }} &middot; Uploaded {{ $proof->uploaded_at?->diffForHumans() }}</div>
                                </div>
                                <span class="badge text-bg-warning">₱{{ number_format((float) $proof->amount_claimed, 2) }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                <div class="small fw-semibold text-uppercase text-muted-brand mb-2">New Booking Inquiries</div>
                <div class="list-group">
                    @forelse($pendingRequests as $req)
                        <a href="{{ route('owner.bookings.show', $req->id) }}" wire:navigate class="list-group-item list-group-item-action d-flex justify-content-between align-items-center small">
                            <div>
                                <strong>{{ $req->reference_code }}</strong> &middot; {{ $req->customer?->full_name }}
                                <div class="text-muted-brand">{{ $req->event_type }} on {{ $req->event_date?->format('M j, Y') }}</div>
                            </div>
                            <span class="badge text-bg-secondary">{{ $req->status }}</span>
                        </a>
                    @empty
                        <div class="text-muted-brand small py-2">No pending booking inquiries right now.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right Column: Stock & Prep Readiness -->
        <div class="col-lg-5">
            <div class="card brand-card rounded-4 shadow-sm p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h5 mb-0">7-Day Prep Stock Readiness</h2>
                    <a href="{{ route('owner.inventory') }}" wire:navigate class="small text-decoration-none text-nowrap">Inventory &rarr;</a>
                </div>
                @forelse($readinessForecast as $row)
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                        <div>
                            <div class="fw-semibold">{{ $row['item_name'] }}</div>
                            <div class="text-muted-brand">Need {{ $row['required_qty'] }} {{ $row['unit_of_measure'] }} &middot; Stock {{ $row['current_stock'] }}</div>
                        </div>
                        @if($row['deficit'] > 0)
                            <span class="badge text-bg-danger">Short {{ $row['deficit'] }}</span>
                        @else
                            <span class="badge text-bg-success">Ready</span>
                        @endif
                    </div>
                @empty
                    <p class="small text-muted-brand mb-0">No mapped consumable demand in the next 7 days.</p>
                @endforelse
            </div>

            <div class="card brand-card rounded-4 shadow-sm p-4">
                <h2 class="h5 mb-3">Low-Stock Alerts</h2>
                @forelse($lowStockItems as $inv)
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                        <div>
                            <div class="fw-semibold">{{ $inv->item_name }}</div>
                            <div class="text-muted-brand">{{ $inv->category }} &middot; Reorder at {{ $inv->reorder_threshold }} {{ $inv->unit_of_measure }}</div>
                        </div>
                        <span class="badge text-bg-danger">{{ $inv->current_stock }} {{ $inv->unit_of_measure }}</span>
                    </div>
                @empty
                    <p class="small text-success mb-0"><i class="bi bi-check-circle me-1"></i>All consumables are above reorder thresholds.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
