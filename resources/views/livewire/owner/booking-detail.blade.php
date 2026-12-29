<div>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <a href="{{ route('owner.bookings') }}" wire:navigate class="btn btn-brand-outline btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Bookings
        </a>
        <div class="btn-group" role="group">
            <button type="button" wire:click="$set('activeTab', 'overview')" class="btn btn-sm {{ $activeTab === 'overview' ? 'btn-brand' : 'btn-brand-outline' }}">Overview &amp; Actions</button>
            <button type="button" wire:click="$set('activeTab', 'prep')" class="btn btn-sm {{ $activeTab === 'prep' ? 'btn-brand' : 'btn-brand-outline' }}">Prep Sheet &amp; Stock</button>
        </div>
    </div>

    <!-- Header Summary Card -->
    <div class="card brand-card rounded-4 shadow-sm p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <div class="small text-muted-brand">Reference Code &middot; {{ str_replace('_', ' ', $booking->booking_source) }}</div>
                <h2 class="h3 font-monospace mb-1">{{ $booking->reference_code }}</h2>
                <div class="fw-semibold">{{ $booking->customer?->full_name }} &middot; {{ $booking->customer?->phone_raw }} @if($booking->customer?->email) &middot; {{ $booking->customer->email }} @endif</div>
            </div>
            <div class="text-end">
                <span class="badge rounded-pill fs-6 px-3 py-2
                    @if(in_array($booking->status, ['Confirmed', 'Completed'])) text-bg-success
                    @elseif(in_array($booking->status, ['Cancelled', 'Rejected'])) text-bg-danger
                    @else text-bg-warning @endif">
                    {{ $booking->status }}
                </span>
                @if($booking->customer?->loyaltyCard)
                    <div class="mt-2">
                        <a href="{{ route('owner.loyalty', ['code' => $booking->customer->loyaltyCard->card_code]) }}" wire:navigate class="btn btn-brand-outline btn-sm">
                            <i class="bi bi-qr-code-scan me-1"></i>Stamp Loyalty Card
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if($activeTab === 'overview')
        <div class="row g-4">
            <div class="col-lg-7">
                <!-- Event Details -->
                <div class="card brand-card rounded-4 shadow-sm p-4 mb-4">
                    <h3 class="h5 mb-3">Event &amp; Package Details</h3>
                    <div class="row g-3 small mb-3">
                        <div class="col-sm-6"><span class="text-muted-brand d-block">Event Type</span><strong>{{ $booking->event_type }}</strong></div>
                        <div class="col-sm-6"><span class="text-muted-brand d-block">Date &amp; Time</span><strong>{{ $booking->event_date?->format('F j, Y') }} {{ $booking->event_time ? '· ' . $booking->event_time : '' }}</strong></div>
                        <div class="col-12"><span class="text-muted-brand d-block">Venue</span><strong>{{ $booking->event_location }}</strong></div>
                        @if($booking->special_requests)
                            <div class="col-12"><span class="text-muted-brand d-block">Special Requests / Dietary Notes</span><div class="p-2 bg-light rounded-3 border mt-1">{{ $booking->special_requests }}</div></div>
                        @endif
                    </div>

                    <table class="table table-sm align-middle small mb-3">
                        <thead class="table-light"><tr><th>Item</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr></thead>
                        <tbody>
                            @forelse($booking->items as $item)
                                <tr>
                                    <td>{{ $item->displayLabel() }}</td>
                                    <td class="text-center">{{ $item->quantity }}</td>
                                    <td class="text-end fw-semibold">₱{{ number_format((float) $item->unit_price * $item->quantity, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3">{{ $booking->custom_package_label ?: 'Custom Quote' }} ({{ $booking->custom_pax_label ?: 'Custom pax' }})</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                    <div class="row g-2 text-center">
                        <div class="col-4"><div class="p-2 bg-light rounded-3 border"><div class="small text-muted-brand">Total</div><div class="fw-bold">₱{{ number_format((float) $booking->total_price, 2) }}</div></div></div>
                        <div class="col-4"><div class="p-2 bg-light rounded-3 border"><div class="small text-muted-brand">Paid</div><div class="fw-bold text-success">₱{{ number_format((float) $booking->amount_paid_total, 2) }}</div></div></div>
                        <div class="col-4"><div class="p-2 bg-light rounded-3 border"><div class="small text-muted-brand">Balance</div><div class="fw-bold text-danger">₱{{ number_format((float) $booking->balance_due, 2) }}</div></div></div>
                    </div>
                </div>

                <!-- Payment Proofs -->
                <div class="card brand-card rounded-4 shadow-sm p-4">
                    <h3 class="h5 mb-3">Uploaded Payment Receipts</h3>
                    @forelse($booking->paymentProofs->sortByDesc('uploaded_at') as $proof)
                        <div class="border rounded-3 p-3 mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                            <div>
                                <div class="fw-semibold">{{ str_replace('_', ' ', $proof->payment_stage) }} &mdash; ₱{{ number_format((float) $proof->amount_claimed, 2) }}</div>
                                <div class="text-muted-brand">
                                    Uploaded {{ $proof->uploaded_at?->format('M j, Y g:i A') }}
                                    @if($proof->reference_number) &middot; Ref: {{ $proof->reference_number }} @endif
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge {{ $proof->verification_status === 'Verified' ? 'text-bg-success' : ($proof->verification_status === 'Rejected' ? 'text-bg-danger' : 'text-bg-warning') }}">{{ $proof->verification_status }}</span>
                                <button type="button" wire:click="openProof({{ $proof->id }})" class="btn btn-brand-outline btn-sm">Inspect Receipt</button>
                            </div>
                        </div>
                    @empty
                        <p class="small text-muted-brand mb-0">No customer receipts uploaded yet.</p>
                    @endforelse
                </div>
            </div>

            <!-- Owner Actions Panel -->
            <div class="col-lg-5">
                <div class="card brand-card rounded-4 shadow-sm p-4 mb-4">
                    <h3 class="h5 mb-3">Status &amp; Payment Workflow</h3>
                    <div class="d-grid gap-2 mb-4">
                        @if(in_array($booking->status, ['Pending Review', 'Quote Sent']))
                            <button type="button" wire:click="performAction('approve')" class="btn btn-brand">
                                <i class="bi bi-check-circle me-1"></i>Approve &amp; Request Down Payment
                            </button>
                        @endif
                        @if(in_array($booking->status, ['Awaiting Down Payment']))
                            <button type="button" wire:click="performAction('mark_dp_paid')" class="btn btn-success">
                                <i class="bi bi-cash-coin me-1"></i>Record Down Payment &amp; Confirm
                            </button>
                        @endif
                        @if(in_array($booking->status, ['Awaiting Down Payment', 'Confirmed']) && (float) $booking->balance_due > 0)
                            <button type="button" wire:click="performAction('mark_fully_paid')" class="btn btn-brand-outline">
                                <i class="bi bi-check2-all me-1"></i>Mark Remaining Balance Fully Paid
                            </button>
                        @endif
                        @if($booking->status === 'Confirmed')
                            <button type="button" wire:click="performAction('complete')" wire:confirm="Mark this event Completed and auto-deduct mapped consumables from inventory?" class="btn btn-dark">
                                <i class="bi bi-flag-fill me-1"></i>Complete Event &amp; Deduct Stock
                            </button>
                        @endif
                    </div>

                    <!-- Set Custom Quote -->
                    <div class="border-top pt-3 mb-3">
                        <div class="small fw-semibold mb-2">Update Quote Price / Notes</div>
                        <div class="input-group input-group-sm mb-2">
                            <span class="input-group-text">₱</span>
                            <input type="number" step="0.01" wire:model="quoteTotal" class="form-control" placeholder="Total price">
                            <button type="button" wire:click="performAction('set_quote')" class="btn btn-brand-outline">Save Quote</button>
                        </div>
                        <input type="text" wire:model="quoteNotes" class="form-control form-control-sm" placeholder="Promo / quote notes (optional)">
                    </div>

                    <!-- Reschedule -->
                    <div class="border-top pt-3 mb-3">
                        <div class="small fw-semibold mb-2">Reschedule Event</div>
                        <div class="row g-2">
                            <div class="col-6"><input type="date" wire:model="newEventDate" class="form-control form-control-sm"></div>
                            <div class="col-6"><input type="text" wire:model="newEventTime" class="form-control form-control-sm" placeholder="Time"></div>
                            <div class="col-12"><button type="button" wire:click="performAction('reschedule')" class="btn btn-brand-outline btn-sm w-100">Apply New Schedule</button></div>
                        </div>
                    </div>

                    <!-- Cancel / Reject -->
                    @if(! in_array($booking->status, ['Cancelled', 'Rejected', 'Completed']))
                        <div class="border-top pt-3">
                            <div class="small fw-semibold text-danger mb-2">Cancel or Reject</div>
                            <div class="input-group input-group-sm mb-2">
                                <span class="input-group-text">Refund ₱</span>
                                <input type="number" step="0.01" min="0" wire:model="cancelRefund" class="form-control">
                                <button type="button" wire:click="performAction('cancel')" wire:confirm="Cancel this booking?" class="btn btn-outline-danger">Cancel Booking</button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @else
        <!-- Prep Sheet Tab -->
        <div class="card brand-card rounded-4 shadow-sm p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h3 class="h4 mb-1">Event Prep Sheet &amp; Consumable Forecast</h3>
                    <div class="small text-muted-brand">{{ $booking->reference_code }} &middot; {{ $booking->event_date?->format('F j, Y') }} &middot; {{ $booking->event_location }}</div>
                </div>
                <button type="button" onclick="window.print()" class="btn btn-brand-outline btn-sm d-print-none">
                    <i class="bi bi-printer me-1"></i>Print Prep Sheet
                </button>
            </div>
            <div class="table-responsive">
                <table class="table align-middle small mb-0">
                    <thead class="table-light">
                        <tr><th>Consumable Ingredient</th><th class="text-end">Required</th><th class="text-end">On Hand</th><th class="text-end">Status</th></tr>
                    </thead>
                    <tbody>
                        @forelse($requirements as $req)
                            <tr>
                                <td class="fw-semibold">{{ $req['item_name'] }}</td>
                                <td class="text-end">{{ $req['required_qty'] }} {{ $req['unit_of_measure'] }}</td>
                                <td class="text-end">{{ $req['current_stock'] }} {{ $req['unit_of_measure'] }}</td>
                                <td class="text-end">
                                    @if($req['deficit'] > 0)
                                        <span class="badge text-bg-danger">Need +{{ $req['deficit'] }} {{ $req['unit_of_measure'] }}</span>
                                    @else
                                        <span class="badge text-bg-success">Sufficient</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted-brand py-4">No consumable recipe mappings linked to this booking&rsquo;s tiers yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Private Receipt Inspection Modal -->
    @if($previewProof)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.55);">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content rounded-4 border-0">
                    <div class="modal-header">
                        <h2 class="modal-title h5">Receipt Verification &mdash; {{ str_replace('_', ' ', $previewProof->payment_stage) }}</h2>
                        <button type="button" class="btn-close" wire:click="$set('previewProofId', null)" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="text-center bg-light rounded-3 p-2 mb-3">
                            <img src="{{ route('owner.receipts.show', $previewProof->id) }}" alt="Customer payment receipt"
                                 class="img-fluid rounded-3" style="max-height: 420px;">
                        </div>
                        <div class="small mb-3">
                            Claimed Amount: <strong>₱{{ number_format((float) $previewProof->amount_claimed, 2) }}</strong>
                            @if($previewProof->reference_number) &middot; Ref #: <strong>{{ $previewProof->reference_number }}</strong> @endif
                        </div>
                        @if($previewProof->verification_status === 'Pending')
                            <div class="row g-2 align-items-end">
                                <div class="col-md-5">
                                    <label class="form-label small fw-medium">Verified Amount (₱)</label>
                                    <input type="number" step="0.01" wire:model="verifyAmount" class="form-control">
                                </div>
                                <div class="col-md-7">
                                    <button type="button" wire:click="performAction('verify_payment')" class="btn btn-success w-100">
                                        <i class="bi bi-check-lg me-1"></i>Verify Payment &amp; Confirm Booking
                                    </button>
                                </div>
                                <div class="col-md-8 mt-2">
                                    <input type="text" wire:model="proofRejectReason" class="form-control form-control-sm" placeholder="Reason if rejecting receipt (e.g., blurry or wrong amount)">
                                </div>
                                <div class="col-md-4 mt-2">
                                    <button type="button" wire:click="performAction('reject_payment')" class="btn btn-outline-danger btn-sm w-100">Reject Receipt</button>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
