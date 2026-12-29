@extends('layouts.customer')

@push('styles')
<link href="{{ asset('assets/css/booking.css') }}" rel="stylesheet">
@endpush

@section('content')
<main id="main-content" class="py-4 py-md-5">
    <div class="container">
        <div class="text-center mb-4">
            <span class="badge rounded-pill text-bg-light border text-dark mb-2">Online Grazing Reservation</span>
            <h1 class="display-5 mb-2">Book a Grazing Table</h1>
            <p class="text-muted-brand mx-auto mb-0" style="max-width: 640px;">
                Check live event availability, pick your grazing set &amp; guest count, and reserve your date in 3 simple steps.
            </p>
        </div>

        <!-- Stepper -->
        <div class="d-flex justify-content-center gap-2 gap-md-4 mb-4 flex-wrap" id="bookingStepper">
            <span class="badge rounded-pill px-3 py-2 fs-6 bg-dark text-white" data-step-badge="1">1. Choose Package &amp; Date</span>
            <span class="badge rounded-pill px-3 py-2 fs-6 text-bg-light border text-dark" data-step-badge="2">2. Event &amp; Contact Details</span>
            <span class="badge rounded-pill px-3 py-2 fs-6 text-bg-light border text-dark" data-step-badge="3">3. Review &amp; Submit</span>
        </div>

        <div id="bookingSuccessCard" class="card brand-card leaf-frame rounded-4 shadow-sm p-4 p-md-5 text-center mx-auto d-none" style="max-width: 680px;">
            <div class="state-panel-icon mx-auto mb-3"><i class="bi bi-check-lg fs-3"></i></div>
            <h2 class="h3 mb-2">Booking Request Submitted!</h2>
            <p class="text-muted-brand mb-3">
                Thank you for booking with us! Save your reference code below to check approval status, view QR payment channels, and upload your down payment receipt.
            </p>
            <div class="p-3 bg-light rounded-4 border d-inline-block mb-4 px-4">
                <div class="small text-muted-brand">Reference Code</div>
                <div class="fs-3 fw-bold font-monospace" id="successRefCode">—</div>
            </div>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a id="successTrackLink" href="{{ route('track') }}" class="btn btn-brand">
                    <i class="bi bi-search me-1"></i>Open Booking Tracker
                </a>
                <a href="{{ route('loyalty') }}" class="btn btn-brand-outline">
                    <i class="bi bi-qr-code me-1"></i>Open Loyalty Card
                </a>
            </div>
        </div>

        <div id="bookingWizardRow" class="row g-4 align-items-start">
            <div class="col-lg-8">
                <div id="bookingFormAlert" class="alert alert-danger rounded-3 d-none"></div>

                <!-- STEP 1 -->
                <section id="wizardStep1" class="card brand-card rounded-4 shadow-sm p-4 p-md-5 mb-4">
                    <h2 class="h4 mb-1">Step 1: Select Date, Package &amp; Add-ons</h2>
                    <p class="small text-muted-brand mb-4">
                        Minimum advance prep notice is <strong>{{ $prepLeadDays }} days</strong>. Earliest available date: <strong>{{ $earliestDate }}</strong>.
                    </p>

                    <!-- Interactive Availability Calendar -->
                    <div class="border rounded-4 p-3 p-md-4 bg-white mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <button type="button" class="btn btn-brand-outline btn-sm" id="calPrevBtn" aria-label="Previous month">
                                <i class="bi bi-chevron-left"></i>
                            </button>
                            <h3 class="h5 mb-0" id="calMonthLabel">Loading...</h3>
                            <button type="button" class="btn btn-brand-outline btn-sm" id="calNextBtn" aria-label="Next month">
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>
                        <div class="row row-cols-7 g-1 text-center small fw-semibold text-muted-brand mb-2">
                            <div class="col">Sun</div><div class="col">Mon</div><div class="col">Tue</div>
                            <div class="col">Wed</div><div class="col">Thu</div><div class="col">Fri</div><div class="col">Sat</div>
                        </div>
                        <div id="calGrid" class="d-grid gap-1" style="grid-template-columns: repeat(7, 1fr);"></div>
                        <div class="d-flex flex-wrap gap-3 mt-3 small text-muted-brand">
                            <span><span class="badge bg-success-subtle text-success border">Available</span> Open slot</span>
                            <span><span class="badge bg-secondary-subtle text-secondary">Unavailable</span> Prep window / Full / Blocked</span>
                            <span>Selected: <strong id="selectedDateLabel" class="text-dark">None yet</strong></span>
                        </div>
                    </div>

                    <!-- Package & Tier Selector -->
                    <h3 class="h5 mb-3">Choose a Grazing Package &amp; Guest Tier *</h3>
                    <div class="row g-3 mb-4">
                        @foreach($packages as $pkg)
                            <div class="col-md-6">
                                <div class="border rounded-4 p-3 bg-white h-100 d-flex flex-column">
                                    <div class="fw-bold mb-1">{{ $pkg->name }}</div>
                                    <p class="small text-muted-brand mb-3">{{ \Illuminate\Support\Str::limit($pkg->description, 95) }}</p>
                                    <div class="d-flex flex-column gap-2 mt-auto">
                                        @foreach($pkg->tiers as $tier)
                                            <label class="d-flex justify-content-between align-items-center border rounded-3 px-3 py-2 small bg-light" style="cursor:pointer;">
                                                <span class="d-flex align-items-center gap-2">
                                                    <input type="radio"
                                                           name="selected_package_tier"
                                                           value="{{ $tier->id }}"
                                                           data-pkg-id="{{ $pkg->id }}"
                                                           data-label="{{ $pkg->name }} ({{ $tier->pax_count }} pax)"
                                                           data-price="{{ (float) $tier->price }}"
                                                           class="form-check-input mt-0"
                                                           @checked(
                                                               ($preselectedTierId && $preselectedTierId === $tier->id) ||
                                                               (! $preselectedTierId && $preselectedPackageId && $preselectedPackageId === $pkg->id && $loop->first)
                                                           )>
                                                    <span class="fw-medium">{{ $tier->pax_count }} pax</span>
                                                </span>
                                                <span class="fw-bold">₱{{ number_format((float) $tier->price, 0) }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Optional Add-ons -->
                    @if($addons->isNotEmpty())
                        <h3 class="h5 mb-3">Optional Add-ons</h3>
                        <div class="row g-3 mb-4">
                            @foreach($addons as $addon)
                                <div class="col-md-6">
                                    <div class="border rounded-4 p-3 bg-white h-100">
                                        <div class="fw-semibold mb-1">{{ $addon->name }}</div>
                                        <p class="small text-muted-brand mb-2">{{ $addon->description }}</p>
                                        @foreach($addon->tiers as $tier)
                                            <label class="d-flex justify-content-between align-items-center border rounded-3 px-3 py-2 small bg-light mb-2" style="cursor:pointer;">
                                                <span class="d-flex align-items-center gap-2">
                                                    <input type="checkbox"
                                                           class="form-check-input mt-0 addon-checkbox"
                                                           value="{{ $tier->id }}"
                                                           data-label="{{ $addon->name }} ({{ $tier->pax_label }})"
                                                           data-price="{{ (float) $tier->price }}">
                                                    <span>{{ $tier->pax_label }}</span>
                                                </span>
                                                <span class="fw-bold">₱{{ number_format((float) $tier->price, 0) }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="d-flex justify-content-end">
                        <button type="button" class="btn btn-brand px-4" id="toStep2Btn">
                            Continue to Event Details <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </div>
                </section>

                <!-- STEP 2 -->
                <section id="wizardStep2" class="card brand-card rounded-4 shadow-sm p-4 p-md-5 mb-4 d-none">
                    <h2 class="h4 mb-3">Step 2: Event &amp; Contact Details</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-medium" for="bFullName">Full Name *</label>
                            <input id="bFullName" type="text" class="form-control" placeholder="e.g., Camille Santos" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium" for="bPhone">Philippine Mobile Number *</label>
                            <input id="bPhone" type="tel" class="form-control" placeholder="09XX XXX XXXX" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium" for="bEmail">Email Address (for status updates &amp; receipts)</label>
                            <input id="bEmail" type="email" class="form-control" placeholder="you@example.com">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium" for="bEventType">Event Type *</label>
                            <select id="bEventType" class="form-select" required>
                                @foreach($eventTypes as $et)
                                    <option value="{{ $et }}">{{ $et }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium" for="bEventTime">Event Start Time</label>
                            <input id="bEventTime" type="text" class="form-control" placeholder="e.g., 3:00 PM">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium" for="bEventLocation">Venue Name &amp; Address *</label>
                            <input id="bEventLocation" type="text" class="form-control" placeholder="Full venue &amp; city" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium" for="bSpecialRequests">Dietary Notes, Allergies &amp; Styling Preferences</label>
                            <textarea id="bSpecialRequests" rows="3" class="form-control" placeholder="Pork-free, nut allergy, rustic olive floral motif..."></textarea>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mt-4">
                        <button type="button" class="btn btn-brand-outline" id="backToStep1Btn">
                            <i class="bi bi-arrow-left me-1"></i>Back
                        </button>
                        <button type="button" class="btn btn-brand px-4" id="toStep3Btn">
                            Review Booking <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </div>
                </section>

                <!-- STEP 3 -->
                <section id="wizardStep3" class="card brand-card rounded-4 shadow-sm p-4 p-md-5 mb-4 d-none">
                    <h2 class="h4 mb-3">Step 3: Review &amp; Confirm Inquiry</h2>
                    <div id="reviewDetailsBox" class="bg-light rounded-4 p-3 p-md-4 mb-4 small"></div>
                    <div class="alert alert-warning rounded-3 small mb-4">
                        <i class="bi bi-info-circle me-1"></i>
                        No payment is required right now. Once we approve your request, you&rsquo;ll receive an email unlocking GCash / Maya / Bank QR payment and receipt upload on your Booking Tracker ({{ $dpPercent }}% down payment required to lock your date).
                    </div>
                    <div class="d-flex justify-content-between">
                        <button type="button" class="btn btn-brand-outline" id="backToStep2Btn">
                            <i class="bi bi-arrow-left me-1"></i>Edit Details
                        </button>
                        <button type="button" class="btn btn-brand px-4" id="submitBookingBtn">
                            <i class="bi bi-check2-circle me-1"></i>Submit Booking Request
                        </button>
                    </div>
                </section>
            </div>

            <!-- Sticky Running Summary -->
            <div class="col-lg-4">
                <aside class="card brand-card rounded-4 shadow-sm p-4 sticky-top" style="top: 96px;">
                    <h2 class="h5 mb-3">Booking Summary</h2>
                    <div class="small text-muted-brand mb-1">Selected Event Date</div>
                    <div class="fw-semibold mb-3" id="summaryDate">Not selected</div>

                    <div class="small text-muted-brand mb-1">Selected Items</div>
                    <ul class="list-unstyled d-flex flex-column gap-2 small mb-3" id="summaryItems">
                        <li class="text-muted-brand">No package selected yet.</li>
                    </ul>

                    <hr class="my-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-semibold">Estimated Total</span>
                        <span class="fs-4 fw-bold text-primary-brand" id="summaryTotal">₱0.00</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center small text-muted-brand">
                        <span>{{ $dpPercent }}% Down Payment (upon approval)</span>
                        <span class="fw-semibold" id="summaryDp">₱0.00</span>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</main>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const earliestDate = @json($earliestDate);
    const dpRate = {{ $dpRate }};
    const availabilityUrl = @json(route('api.availability'));
    const storeUrl = @json(route('api.bookings.store'));
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    const now = new Date(earliestDate + 'T00:00:00');
    let calYear = now.getFullYear();
    let calMonth = now.getMonth() + 1;
    let selectedDate = '';

    const fmtPeso = v => '₱' + Number(v || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function showAlert(msg) {
        const box = document.getElementById('bookingFormAlert');
        if (!msg) { box.classList.add('d-none'); return; }
        box.textContent = msg;
        box.classList.remove('d-none');
        box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function setStep(step) {
        showAlert('');
        [1, 2, 3].forEach(n => {
            document.getElementById('wizardStep' + n).classList.toggle('d-none', n !== step);
            const b = document.querySelector(`[data-step-badge="${n}"]`);
            if (b) {
                b.classList.toggle('bg-dark', n === step);
                b.classList.toggle('text-white', n === step);
                b.classList.toggle('text-bg-light', n !== step);
                b.classList.toggle('border', n !== step);
                b.classList.toggle('text-dark', n !== step);
            }
        });
    }

    function getSelectedItems() {
        const items = [];
        const pkg = document.querySelector('input[name="selected_package_tier"]:checked');
        if (pkg) {
            items.push({
                item_type: 'Package',
                package_tier_id: Number(pkg.value),
                quantity: 1,
                label: pkg.dataset.label,
                price: Number(pkg.dataset.price || 0),
            });
        }
        document.querySelectorAll('.addon-checkbox:checked').forEach(cb => {
            items.push({
                item_type: 'Addon',
                addon_tier_id: Number(cb.value),
                quantity: 1,
                label: cb.dataset.label,
                price: Number(cb.dataset.price || 0),
            });
        });
        return items;
    }

    function updateSummary() {
        document.getElementById('summaryDate').textContent = selectedDate || 'Not selected';
        document.getElementById('selectedDateLabel').textContent = selectedDate || 'None yet';
        const items = getSelectedItems();
        const ul = document.getElementById('summaryItems');
        if (!items.length) {
            ul.innerHTML = '<li class="text-muted-brand">No package selected yet.</li>';
        } else {
            ul.innerHTML = items.map(it =>
                `<li class="d-flex justify-content-between gap-2"><span>${it.label}</span><span class="fw-semibold">${fmtPeso(it.price)}</span></li>`
            ).join('');
        }
        const total = items.reduce((acc, it) => acc + it.price, 0);
        document.getElementById('summaryTotal').textContent = fmtPeso(total);
        document.getElementById('summaryDp').textContent = fmtPeso(total * dpRate);
    }

    async function loadCalendar() {
        const label = document.getElementById('calMonthLabel');
        const grid = document.getElementById('calGrid');
        const dt = new Date(calYear, calMonth - 1, 1);
        label.textContent = dt.toLocaleString('en-US', { month: 'long', year: 'numeric' });
        grid.innerHTML = '<div class="text-center py-4 text-muted-brand" style="grid-column: 1/-1;">Checking open slots...</div>';

        const resp = await fetch(`${availabilityUrl}?year=${calYear}&month=${calMonth}`);
        const json = await resp.json();
        const days = json?.data?.days || [];
        const firstWeekday = new Date(calYear, calMonth - 1, 1).getDay();

        grid.innerHTML = '';
        for (let i = 0; i < firstWeekday; i++) {
            grid.appendChild(document.createElement('div'));
        }

        days.forEach(d => {
            const btn = document.createElement('button');
            btn.type = 'button';
            const dayNum = Number(d.date.split('-')[2]);
            const tooEarly = d.date < earliestDate;
            const open = d.is_available && !tooEarly;
            btn.className = 'btn btn-sm py-2 rounded-3 border ' + (
                selectedDate === d.date ? 'btn-brand' :
                open ? 'btn-light text-dark' : 'btn-light text-muted opacity-50'
            );
            btn.disabled = !open;
            btn.innerHTML = `<div class="fw-semibold">${dayNum}</div><div style="font-size:10px;">${open ? d.remaining_slots + ' left' : (tooEarly ? 'Prep' : 'Full')}</div>`;
            if (open) {
                btn.addEventListener('click', () => {
                    selectedDate = d.date;
                    updateSummary();
                    loadCalendar();
                });
            }
            grid.appendChild(btn);
        });
    }

    document.getElementById('calPrevBtn').addEventListener('click', () => {
        calMonth--;
        if (calMonth < 1) { calMonth = 12; calYear--; }
        loadCalendar();
    });
    document.getElementById('calNextBtn').addEventListener('click', () => {
        calMonth++;
        if (calMonth > 12) { calMonth = 1; calYear++; }
        loadCalendar();
    });

    document.querySelectorAll('input[name="selected_package_tier"], .addon-checkbox').forEach(el => {
        el.addEventListener('change', updateSummary);
    });

    document.getElementById('toStep2Btn').addEventListener('click', () => {
        if (!selectedDate) return showAlert('Please pick an available event date on the calendar.');
        if (!document.querySelector('input[name="selected_package_tier"]:checked')) return showAlert('Please choose a grazing package tier.');
        setStep(2);
    });

    document.getElementById('backToStep1Btn').addEventListener('click', () => setStep(1));
    document.getElementById('backToStep2Btn').addEventListener('click', () => setStep(2));

    document.getElementById('toStep3Btn').addEventListener('click', () => {
        const name = document.getElementById('bFullName').value.trim();
        const phone = document.getElementById('bPhone').value.trim();
        const loc = document.getElementById('bEventLocation').value.trim();
        if (!name || !phone || !loc) return showAlert('Please fill in your full name, mobile number, and venue.');
        const items = getSelectedItems();
        const total = items.reduce((a, i) => a + i.price, 0);
        document.getElementById('reviewDetailsBox').innerHTML = `
            <div class="row g-2">
                <div class="col-sm-6"><span class="text-muted-brand">Name:</span> <strong>${name}</strong></div>
                <div class="col-sm-6"><span class="text-muted-brand">Mobile:</span> <strong>${phone}</strong></div>
                <div class="col-sm-6"><span class="text-muted-brand">Email:</span> <strong>${document.getElementById('bEmail').value.trim() || '—'}</strong></div>
                <div class="col-sm-6"><span class="text-muted-brand">Event:</span> <strong>${document.getElementById('bEventType').value}</strong></div>
                <div class="col-sm-6"><span class="text-muted-brand">Date &amp; Time:</span> <strong>${selectedDate} ${document.getElementById('bEventTime').value.trim()}</strong></div>
                <div class="col-sm-6"><span class="text-muted-brand">Venue:</span> <strong>${loc}</strong></div>
                <div class="col-12 mt-2 pt-2 border-top"><span class="text-muted-brand">Selected Items:</span> ${items.map(i => i.label).join(', ')}</div>
                <div class="col-12"><span class="text-muted-brand">Estimated Total:</span> <strong>${fmtPeso(total)}</strong></div>
            </div>`;
        setStep(3);
    });

    document.getElementById('submitBookingBtn').addEventListener('click', async () => {
        const btn = document.getElementById('submitBookingBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Submitting...';
        showAlert('');

        try {
            const payload = {
                full_name: document.getElementById('bFullName').value.trim(),
                phone: document.getElementById('bPhone').value.trim(),
                email: document.getElementById('bEmail').value.trim() || null,
                event_type: document.getElementById('bEventType').value,
                event_date: selectedDate,
                event_time: document.getElementById('bEventTime').value.trim() || null,
                event_location: document.getElementById('bEventLocation').value.trim(),
                special_requests: document.getElementById('bSpecialRequests').value.trim() || null,
                items: getSelectedItems().map(({ item_type, package_tier_id, addon_tier_id, quantity }) => ({
                    item_type, package_tier_id, addon_tier_id, quantity
                })),
            };

            const resp = await fetch(storeUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify(payload),
            });
            const data = await resp.json();
            if (!resp.ok || !data.success) {
                throw new Error(data.error || data.message || 'Unable to submit booking. Please check your details.');
            }

            document.getElementById('bookingWizardRow').classList.add('d-none');
            document.getElementById('bookingStepper').classList.add('d-none');
            document.getElementById('successRefCode').textContent = data.data.reference_code;
            document.getElementById('successTrackLink').href = data.data.track_url;
            document.getElementById('bookingSuccessCard').classList.remove('d-none');
        } catch (err) {
            showAlert(err.message);
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Submit Booking Request';
        }
    });

    updateSummary();
    loadCalendar();
});
</script>
@endpush
