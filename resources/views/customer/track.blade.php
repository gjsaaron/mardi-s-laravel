@extends('layouts.customer')

@section('content')
<main id="main-content" class="py-4 py-md-5">
    <div class="container">
        <div class="text-center mb-4">
            <span class="badge rounded-pill text-bg-light border text-dark mb-2">Self-Service Booking Status</span>
            <h1 class="display-5 mb-2">Track Your Booking</h1>
            <p class="text-muted-brand mx-auto mb-0" style="max-width: 600px;">
                Enter your reference code and mobile number or email to check approval status, view payment QR channels, and upload payment receipts.
            </p>
        </div>

        <!-- Lookup Form -->
        <div class="card brand-card rounded-4 shadow-sm p-4 mb-4 mx-auto" style="max-width: 780px;">
            <form method="GET" action="{{ route('track') }}" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-medium" for="trackRef">Booking Reference Code</label>
                    <input id="trackRef" name="ref" type="text" class="form-control font-monospace"
                           placeholder="e.g., MBB-2026-0001" value="{{ $ref }}" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-medium" for="trackContact">Mobile Number or Email</label>
                    <input id="trackContact" name="contact" type="text" class="form-control"
                           placeholder="0917... or you@email.com" value="{{ $contact }}" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-brand w-100">Find</button>
                </div>
            </form>
        </div>

        @if(session('tracker_success'))
            <div class="alert alert-success rounded-4 mx-auto mb-4" style="max-width: 880px;">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('tracker_success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger rounded-4 mx-auto mb-4" style="max-width: 880px;">
                <ul class="mb-0 small">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($searched && ! $booking)
            <div class="card brand-card rounded-4 shadow-sm p-5 text-center mx-auto" style="max-width: 640px;">
                <div class="state-panel-icon mx-auto mb-3"><i class="bi bi-search"></i></div>
                <h2 class="h4 mb-2">Booking Not Found</h2>
                <p class="text-muted-brand mb-0">
                    Double-check your reference code (e.g., <code>MBB-2026-0001</code>) and use the same mobile number or email submitted during booking.
                </p>
            </div>
        @endif

        @if($booking)
            @php
                $dpRate = (float) $settings->down_payment_rate;
                $dpPct = $settings->downPaymentPercent();
                $requiredDp = round(((float) $booking->total_price) * $dpRate, 2);
                $canUpload = in_array($booking->status, ['Awaiting Down Payment', 'Confirmed'], true) && ! $booking->is_fully_paid && (float) $booking->balance_due > 0;
                $hasPendingProof = $booking->paymentProofs->where('verification_status', 'Pending')->isNotEmpty();
            @endphp
            <div class="mx-auto" style="max-width: 900px;">
                <div class="card brand-card rounded-4 shadow-sm p-4 p-md-5 mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                        <div>
                            <div class="small text-muted-brand">Reference Code</div>
                            <h2 class="h3 font-monospace mb-1">{{ $booking->reference_code }}</h2>
                            <div class="text-muted-brand">{{ $booking->customer?->full_name }} &middot; {{ $booking->event_type }}</div>
                        </div>
                        <span class="badge rounded-pill fs-6 px-3 py-2
                            @if(in_array($booking->status, ['Confirmed', 'Completed'])) text-bg-success
                            @elseif(in_array($booking->status, ['Cancelled', 'Rejected'])) text-bg-danger
                            @else text-bg-warning @endif">
                            {{ $booking->status }}
                        </span>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-sm-4">
                            <div class="p-3 rounded-3 bg-light border h-100">
                                <div class="small text-muted-brand">Event Date &amp; Time</div>
                                <div class="fw-semibold">{{ $booking->event_date?->format('F j, Y') }}</div>
                                <div class="small text-muted-brand">{{ $booking->event_time ?: 'Time TBD' }}</div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="p-3 rounded-3 bg-light border h-100">
                                <div class="small text-muted-brand">Venue</div>
                                <div class="fw-semibold">{{ $booking->event_location }}</div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="p-3 rounded-3 bg-light border h-100">
                                <div class="small text-muted-brand">Payment Summary</div>
                                <div class="fw-bold">Total: ₱{{ number_format((float) $booking->total_price, 2) }}</div>
                                <div class="small text-success">Paid: ₱{{ number_format((float) $booking->amount_paid_total, 2) }}</div>
                                <div class="small text-danger fw-semibold">Balance: ₱{{ number_format((float) $booking->balance_due, 2) }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Line Items -->
                    <h3 class="h6 text-uppercase text-muted-brand mb-2">Package &amp; Items</h3>
                    <div class="table-responsive mb-4">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Item</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr>
                            </thead>
                            <tbody>
                                @forelse($booking->items as $item)
                                    <tr>
                                        <td>{{ $item->displayLabel() }}</td>
                                        <td class="text-center">{{ $item->quantity }}</td>
                                        <td class="text-end fw-semibold">₱{{ number_format((float) $item->unit_price * $item->quantity, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3">{{ $booking->custom_package_label ?: 'Custom Grazing Table' }} ({{ $booking->custom_pax_label ?: 'Custom pax' }})</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Actions Bar -->
                    <div class="d-flex flex-wrap gap-2 mb-4">
                        @if($canUpload)
                            <button type="button" class="btn btn-brand-outline" data-bs-toggle="modal" data-bs-target="#paymentQrModal">
                                <i class="bi bi-qr-code me-1"></i>View Payment Channels &amp; QR
                            </button>
                        @endif
                        @if($booking->customer?->email)
                            <form method="POST" action="{{ route('track.email-receipt') }}">
                                @csrf
                                <input type="hidden" name="reference_code" value="{{ $booking->reference_code }}">
                                <input type="hidden" name="contact" value="{{ $contact }}">
                                <button type="submit" class="btn btn-brand-outline">
                                    <i class="bi bi-envelope-check me-1"></i>Email Payment Summary
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('loyalty', ['phone' => $booking->customer?->phone_raw]) }}" class="btn btn-brand-outline ms-auto">
                            <i class="bi bi-award me-1"></i>View Loyalty Card
                        </a>
                    </div>

                    <!-- Receipt Upload Form -->
                    @if($canUpload)
                        <div class="border rounded-4 p-4 bg-light mb-4">
                            <h3 class="h5 mb-1">Upload Payment Receipt</h3>
                            <p class="small text-muted-brand mb-3">
                                Required {{ $dpPct }}% Down Payment: <strong>₱{{ number_format($requiredDp, 2) }}</strong> &middot; Remaining Balance: <strong>₱{{ number_format((float) $booking->balance_due, 2) }}</strong>
                            </p>
                            @if($hasPendingProof)
                                <div class="alert alert-info mb-0 small">
                                    <i class="bi bi-hourglass-split me-1"></i>Your latest receipt is currently pending owner verification.
                                </div>
                            @else
                                <form method="POST" action="{{ route('track.upload-receipt') }}" enctype="multipart/form-data" class="row g-3">
                                    @csrf
                                    <input type="hidden" name="reference_code" value="{{ $booking->reference_code }}">
                                    <input type="hidden" name="contact" value="{{ $contact }}">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-medium">Payment Stage</label>
                                        <select name="payment_stage" class="form-select" required>
                                            <option value="Down_Payment" @selected((float) $booking->amount_paid_total <= 0)>Down Payment</option>
                                            <option value="Full_Balance" @selected((float) $booking->amount_paid_total > 0)>Full / Remaining Balance</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-medium">Amount Sent (₱)</label>
                                        <input type="number" step="0.01" min="1" name="amount_claimed" class="form-control"
                                               value="{{ (float) $booking->amount_paid_total <= 0 ? $requiredDp : (float) $booking->balance_due }}" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-medium">GCash / Bank Ref No.</label>
                                        <input type="text" name="reference_number" class="form-control" placeholder="Optional reference #">
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label small fw-medium">Receipt Screenshot (JPG, PNG, WEBP · Max 5MB)</label>
                                        <input type="file" name="receipt_image" class="form-control" accept="image/jpeg,image/png,image/webp" required>
                                    </div>
                                    <div class="col-md-4 d-flex align-items-end">
                                        <button type="submit" class="btn btn-brand w-100">
                                            <i class="bi bi-upload me-1"></i>Upload Receipt
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endif

                    <!-- Uploaded Proofs History -->
                    @if($booking->paymentProofs->isNotEmpty())
                        <h3 class="h6 text-uppercase text-muted-brand mb-2">Submitted Payment Proofs</h3>
                        <div class="list-group">
                            @foreach($booking->paymentProofs->sortByDesc('uploaded_at') as $proof)
                                <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold">{{ str_replace('_', ' ', $proof->payment_stage) }} &mdash; ₱{{ number_format((float) $proof->amount_claimed, 2) }}</div>
                                        <div class="small text-muted-brand">
                                            Uploaded {{ $proof->uploaded_at?->format('M j, Y g:i A') }}
                                            @if($proof->reference_number) &middot; Ref: {{ $proof->reference_number }} @endif
                                        </div>
                                        @if($proof->rejection_reason)
                                            <div class="small text-danger">Note: {{ $proof->rejection_reason }}</div>
                                        @endif
                                    </div>
                                    <span class="badge rounded-pill
                                        @if($proof->verification_status === 'Verified') text-bg-success
                                        @elseif($proof->verification_status === 'Rejected') text-bg-danger
                                        @else text-bg-warning @endif">
                                        {{ $proof->verification_status }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Payment QR Channels Modal -->
            <div class="modal fade" id="paymentQrModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content rounded-4 border-0">
                        <div class="modal-header">
                            <h2 class="modal-title h5">Official Payment Channels</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            @foreach((is_array($settings->payment_channels) ? $settings->payment_channels : []) as $ch)
                                @if(! empty($ch['account_number']) || ! empty($ch['qr_image']))
                                    <div class="border rounded-3 p-3 mb-3 bg-light">
                                        <div class="fw-bold">{{ $ch['method'] ?? 'Payment Channel' }}</div>
                                        @if(! empty($ch['account_name']))<div class="small">Account Name: <strong>{{ $ch['account_name'] }}</strong></div>@endif
                                        @if(! empty($ch['account_number']))<div class="small font-monospace">Number: <strong>{{ $ch['account_number'] }}</strong></div>@endif
                                        @if(! empty($ch['qr_image']))
                                            <img src="{{ asset('storage/' . ltrim($ch['qr_image'], '/')) }}" alt="{{ $ch['method'] ?? 'Payment' }} QR" class="img-fluid rounded-3 mt-2 border" style="max-height: 220px;">
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</main>
@endsection
