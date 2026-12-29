@extends('layouts.customer')

@push('styles')
<link href="{{ asset('assets/css/booking.css') }}" rel="stylesheet">
@endpush

@section('content')
<main id="main-content" class="pt-4 pt-md-5 pb-md-5 booking-page-main">
    <div class="container">
        <header class="text-center mb-4">
            <h1 class="display-5 mb-2">Book Your Grazing Table</h1>
            <p class="text-muted-brand mb-0">
                No account needed. Complete the three steps below to request your date.
            </p>
        </header>

        <!-- 3-Step Booking Wizard (Original Mardi's Style) -->
        <form id="bookingWizard"
              data-down-payment-rate="{{ $dpRate }}"
              data-prep-lead-days="{{ $prepLeadDays }}"
              data-earliest-date="{{ $earliestDate }}"
              data-max-standard-pax="{{ $maxStandardPax }}"
              novalidate>

            <!-- Progress Stepper -->
            <div class="booking-stepper" role="navigation" aria-label="Booking progress">
                <div class="stepper-item is-active" data-stepper-item="1">
                    <span class="stepper-circle">1</span>
                    <span class="stepper-label">Event Details</span>
                </div>
                <div class="stepper-item" data-stepper-item="2">
                    <span class="stepper-circle">2</span>
                    <span class="stepper-label">Menu &amp; Add-ons</span>
                </div>
                <div class="stepper-item" data-stepper-item="3">
                    <span class="stepper-circle">3</span>
                    <span class="stepper-label">Review &amp; Confirm</span>
                </div>
            </div>

            <div class="row g-4">
                <!-- Main Form Steps -->
                <div class="col-lg-8">
                    <!-- Step 1: Event Details -->
                    <section class="card brand-card leaf-frame rounded-4 shadow-sm p-4 p-md-5" data-step-panel="1" aria-labelledby="step1-heading">
                        <h2 id="step1-heading" class="h4 mb-1">1. Event Details</h2>
                        <p class="small text-muted-brand mb-4">Tell us when and where you are celebrating. Crossed-out dates are already fully booked.</p>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="eventType" class="form-label">Event Type</label>
                                <select id="eventType" name="event_type" class="form-select" required>
                                    <option value="">Select Event Type</option>
                                    @foreach($eventTypes as $type)
                                        <option value="{{ $type }}">{{ $type === 'Other' ? 'Other (Please specify)' : $type }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback">Please select your event type.</div>
                                <div id="eventTypeOtherWrap" class="mt-2 d-none">
                                    <label for="eventTypeOther" class="form-label small">Specify Event Type</label>
                                    <input type="text" id="eventTypeOther" name="event_type_other" class="form-control" placeholder="e.g. Housewarming, Gender Reveal">
                                    <div class="invalid-feedback">Please specify your event type.</div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="eventTime" class="form-label">Event Time</label>
                                <select id="eventTime" name="event_time" class="form-select" required>
                                    <option value="">Select Time</option>
                                    @foreach(['8:00 AM','9:00 AM','10:00 AM','11:00 AM','12:00 PM','1:00 PM','2:00 PM','3:00 PM','4:00 PM','5:00 PM','6:00 PM','7:00 PM','8:00 PM'] as $slot)
                                        <option value="{{ $slot }}">{{ $slot }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback">Please select an event time.</div>
                            </div>

                            <!-- Interactive Date Picker with Visibly Disabled Unavailable Dates -->
                            <div class="col-12">
                                <label for="eventDate" class="form-label">
                                    Event Date
                                    <span class="fw-normal text-muted-brand ms-2">Selected: <strong id="selectedDateDisplay">Not selected</strong></span>
                                </label>
                                <div class="small text-muted-brand mb-2">
                                    <i class="bi bi-info-circle me-1 text-golden" aria-hidden="true"></i>
                                    Orders require at least <strong>{{ $prepLeadDays }} days advance prep notice</strong> (earliest bookable date: <strong>{{ $earliestDateFormatted }}</strong>).
                                </div>
                                <input type="hidden" id="eventDate" name="event_date" required>
                                <div class="booking-calendar-card">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <button type="button" class="btn btn-brand-outline btn-sm-touch" id="calendarPrevMonth" aria-label="Previous month">
                                            <i class="bi bi-chevron-left" aria-hidden="true"></i>
                                        </button>
                                        <strong id="calendarMonthLabel" class="font-heading fs-5">Month Year</strong>
                                        <button type="button" class="btn btn-brand-outline btn-sm-touch" id="calendarNextMonth" aria-label="Next month">
                                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                    <div class="booking-calendar-grid mb-1" aria-hidden="true">
                                        <div class="calendar-weekday">Sun</div>
                                        <div class="calendar-weekday">Mon</div>
                                        <div class="calendar-weekday">Tue</div>
                                        <div class="calendar-weekday">Wed</div>
                                        <div class="calendar-weekday">Thu</div>
                                        <div class="calendar-weekday">Fri</div>
                                        <div class="calendar-weekday">Sat</div>
                                    </div>
                                    <div class="booking-calendar-grid" id="bookingCalendarGrid" role="group" aria-label="Available event dates"></div>
                                    <div class="d-flex flex-wrap gap-3 small text-muted-brand mt-3">
                                        <span><span class="calendar-legend-dot calendar-legend-dot--available me-1"></span>Available</span>
                                        <span><span class="calendar-legend-dot calendar-legend-dot--selected me-1"></span>Selected</span>
                                        <span><span class="calendar-legend-dot calendar-legend-dot--unavailable me-1"></span>Unavailable / Booked</span>
                                    </div>
                                </div>
                                <div class="invalid-feedback">Please pick an available date from the calendar.</div>
                            </div>

                            <div class="col-12">
                                <label for="eventVenue" class="form-label">Event Venue &amp; City</label>
                                <input type="text" id="eventVenue" name="venue" class="form-control" placeholder="e.g. Blue Leaf Cosmopolitan, Calamba, Laguna" required>
                                <div class="invalid-feedback">Please enter the event venue or city.</div>
                            </div>
                        </div>
                    </section>

                    <!-- Step 2: Menu & Add-ons -->
                    <section class="card brand-card leaf-frame rounded-4 shadow-sm p-4 p-md-5 d-none" data-step-panel="2" aria-labelledby="step2-heading">
                        <h2 id="step2-heading" class="h4 mb-1">2. Menu &amp; Add-ons</h2>
                        <p class="small text-muted-brand mb-4">Choose your grazing table package, optional add-ons, and any dietary notes.</p>

                        <h3 class="h6 mb-1">Select a Grazing Package</h3>
                        <p class="small text-muted-brand mb-3">
                            Standard packages cover 50&ndash;{{ $maxStandardPax }} guests. More than {{ $maxStandardPax }}? <a href="{{ route('contact') }}#custom-quote">Request a Custom Quote</a>.
                        </p>
                        <div class="row g-3 mb-2" id="bookingPackagesContainer">
                            @foreach($packages as $pkg)
                                @php
                                    $tiers = $pkg->tiers;
                                    $selectedTier = ($preselectedTierId ? $tiers->firstWhere('id', $preselectedTierId) : null) ?? $tiers->first();
                                    $isSelected = ($preselectedTierId && $tiers->contains('id', $preselectedTierId))
                                        || (! $preselectedTierId && $preselectedPackageId && $preselectedPackageId === $pkg->id);
                                    $displayPrice = $selectedTier ? (float) $selectedTier->price : 0.0;
                                @endphp
                                <div class="col-md-6">
                                    <div class="package-select-card d-flex flex-column h-100 {{ $isSelected ? 'is-selected' : '' }}">
                                        <label class="d-flex justify-content-between align-items-start gap-2 mb-1" style="cursor:pointer;">
                                            <div class="form-check mb-0">
                                                <input class="form-check-input"
                                                       type="radio"
                                                       name="package_id"
                                                       value="{{ $pkg->id }}"
                                                       data-package-name="{{ $pkg->name }}"
                                                       @checked($isSelected)>
                                                <span class="fw-semibold ms-1">{{ $pkg->name }}</span>
                                            </div>
                                            <span class="fw-bold text-chocolate" data-pkg-price-display>₱{{ number_format($displayPrice, 0) }}</span>
                                        </label>
                                        <p class="small text-muted-brand ps-4 mb-2 flex-grow-1">{{ $pkg->description }}</p>
                                        @if($tiers->isNotEmpty())
                                            <div class="ps-4">
                                                <select class="form-select form-select-sm package-pax-select" aria-label="Select pax for {{ $pkg->name }}">
                                                    @foreach($tiers as $t)
                                                        <option value="{{ $t->id }}"
                                                                data-pax-count="{{ $t->pax_count }}"
                                                                data-tier-price="{{ (float) $t->price }}"
                                                                @selected($selectedTier && $selectedTier->id === $t->id)>
                                                            {{ $t->pax_count }} pax &mdash; ₱{{ number_format((float) $t->price, 0) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div id="packageSelectionFeedback" class="text-danger small mb-2 d-none">
                            Please choose a grazing package to continue.
                        </div>

                        <hr class="brand-divider">

                        @if($addons->isNotEmpty())
                            <h3 class="h6 mb-3">Optional Add-ons</h3>
                            <div class="d-flex flex-column gap-2 mb-4" id="bookingAddonsContainer">
                                @foreach($addons as $addon)
                                    @foreach($addon->tiers as $tier)
                                        @php $tierLabel = $tier->pax_label !== '' ? ($addon->name . ' (' . $tier->pax_label . ')') : $addon->name; @endphp
                                        <label class="addon-toggle-row d-flex justify-content-between align-items-center gap-3" style="cursor:pointer;">
                                            <div class="form-check mb-0">
                                                <input class="form-check-input"
                                                       type="checkbox"
                                                       name="addons[]"
                                                       value="{{ $tier->id }}"
                                                       data-addon-tier-id="{{ $tier->id }}"
                                                       data-addon-name="{{ $tierLabel }}"
                                                       data-addon-price="{{ (float) $tier->price }}">
                                                <span class="form-check-label">
                                                    <span class="fw-semibold d-block">{{ $tierLabel }}</span>
                                                    <span class="small text-muted-brand">{{ $addon->description }}</span>
                                                </span>
                                            </div>
                                            <span class="fw-semibold text-chocolate text-nowrap">+₱{{ number_format((float) $tier->price, 0) }}</span>
                                        </label>
                                    @endforeach
                                @endforeach
                            </div>
                        @endif

                        <div class="row g-3">
                            <div class="col-12">
                                <span class="form-label d-block">Dietary Preferences &amp; Allergies</span>
                                <div class="d-flex flex-wrap gap-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="allergyPorkFree" name="allergies[]" value="Pork-free">
                                        <label class="form-check-label" for="allergyPorkFree">Pork-free</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="allergyNutFree" name="allergies[]" value="Nut-free">
                                        <label class="form-check-label" for="allergyNutFree">Nut-free</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="allergyVegetarian" name="allergies[]" value="Vegetarian-friendly">
                                        <label class="form-check-label" for="allergyVegetarian">Vegetarian-friendly</label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <label for="specialRequests" class="form-label">Special Requests or Theme Notes</label>
                                <textarea id="specialRequests" name="special_requests" class="form-control" rows="3" placeholder="e.g. Garden cream &amp; olive motif, specific cheese preference, or gate pass details..."></textarea>
                            </div>
                        </div>
                    </section>

                    <!-- Step 3: Review & Confirm -->
                    <section class="card brand-card leaf-frame rounded-4 shadow-sm p-4 p-md-5 d-none" data-step-panel="3" aria-labelledby="step3-heading">
                        <h2 id="step3-heading" class="h4 mb-1">3. Review &amp; Confirm</h2>
                        <p class="small text-muted-brand mb-4">Enter your contact details and review your price breakdown before submitting.</p>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="contactName" class="form-label">Full Name</label>
                                <input type="text" id="contactName" name="contact_name" class="form-control" placeholder="e.g. Camille Santos" required>
                                <div class="invalid-feedback">Please enter your full name.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="contactPhone" class="form-label">Mobile Number</label>
                                <input type="tel" id="contactPhone" name="contact_phone" class="form-control" maxlength="16" placeholder="09171234567 or +639171234567" required>
                                <div class="invalid-feedback">Please enter a valid 11-digit Philippine mobile number.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="contactEmail" class="form-label">Email Address</label>
                                <input type="email" id="contactEmail" name="contact_email" class="form-control" placeholder="camille@example.com" required>
                                <div class="invalid-feedback">Please enter a valid email address.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label d-block">Preferred Update Channel <span class="text-danger">*</span></label>
                                <div id="preferredChannelGroup" class="d-flex flex-wrap gap-3 pt-1">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="preferred_channels[]" id="channelSms" value="SMS / Viber">
                                        <label class="form-check-label" for="channelSms">SMS / Viber</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="preferred_channels[]" id="channelEmail" value="Email" checked>
                                        <label class="form-check-label" for="channelEmail">Email</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="preferred_channels[]" id="channelMessenger" value="Messenger">
                                        <label class="form-check-label" for="channelMessenger">Facebook Messenger</label>
                                    </div>
                                </div>
                                <div id="preferredChannelFeedback" class="invalid-feedback d-none">Please select at least one preferred update channel.</div>
                            </div>
                        </div>

                        <!-- Price & Event Breakdown -->
                        <div class="card brand-card-warm rounded-4 p-3 p-md-4 mb-4">
                            <h3 class="h6 mb-3">Booking Summary</h3>
                            <dl class="row mb-0 small g-2">
                                <dt class="col-sm-4 text-muted-brand">Event</dt>
                                <dd class="col-sm-8 mb-1 fw-semibold" id="reviewEventSummary">—</dd>
                                <dt class="col-sm-4 text-muted-brand">Venue</dt>
                                <dd class="col-sm-8 mb-1" id="reviewVenueSummary">—</dd>
                                <dt class="col-sm-4 text-muted-brand">Package</dt>
                                <dd class="col-sm-8 mb-1" id="reviewPackageLine">—</dd>
                                <dt class="col-sm-4 text-muted-brand">Add-ons</dt>
                                <dd class="col-sm-8 mb-1" id="reviewAddonsLine">None</dd>
                            </dl>
                            <hr class="brand-divider my-3">
                            <div class="d-flex justify-content-between fw-bold mb-1">
                                <span>Total Estimated Amount</span>
                                <span id="reviewTotal">₱0</span>
                            </div>
                            <div class="d-flex justify-content-between text-chocolate fw-semibold small mb-1">
                                <span>{{ $dpPercent }}% Down Payment (to reserve date)</span>
                                <span id="reviewDownPayment">₱0</span>
                            </div>
                            <div class="d-flex justify-content-between text-muted-brand small">
                                <span>{{ $balPercent }}% Balance (due on event day)</span>
                                <span id="reviewBalance">₱0</span>
                            </div>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="termsConsent" required>
                            <label class="form-check-label" for="termsConsent">
                                I understand that a {{ $dpPercent }}% down payment is required to confirm my booking date, and I agree to the booking terms.
                            </label>
                            <div class="invalid-feedback">Please agree to the booking terms before submitting.</div>
                        </div>
                    </section>

                    <!-- Navigation Controls -->
                    <div class="d-flex justify-content-between align-items-center gap-3 mt-4 mb-4 mb-lg-0">
                        <button type="button" class="btn btn-brand-outline d-none" id="bookingPrevBtn">
                            <i class="bi bi-arrow-left" aria-hidden="true"></i>
                            <span>Previous</span>
                        </button>
                        <button type="button" class="btn btn-brand ms-auto" id="bookingNextBtn">
                            <span>Continue</span>
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </button>
                        <button type="submit" class="btn btn-brand ms-auto d-none" id="bookingSubmitBtn">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            <span>Confirm Booking Request</span>
                        </button>
                    </div>
                </div>

                <!-- Desktop Sticky Running Total Panel -->
                <aside class="col-lg-4 d-none d-lg-block" aria-label="Running total summary">
                    <div class="card brand-card rounded-4 shadow-sm p-4 booking-summary-card">
                        <h2 class="h5 mb-3">Running Total</h2>
                        <dl class="row small mb-3 g-2">
                            <dt class="col-5 text-muted-brand">Event Type</dt>
                            <dd class="col-7 text-end mb-0" id="summaryEventType">Not selected</dd>
                            <dt class="col-5 text-muted-brand">Date</dt>
                            <dd class="col-7 text-end mb-0" id="summaryEventDate">Not selected</dd>
                            <dt class="col-5 text-muted-brand">Time</dt>
                            <dd class="col-7 text-end mb-0" id="summaryEventTime">Not selected</dd>
                        </dl>
                        <hr class="brand-divider my-3">
                        <div class="d-flex justify-content-between small mb-2">
                            <span id="summaryPackageName" class="text-muted-brand">Package: Not selected</span>
                            <span id="summaryPackagePrice" class="fw-semibold">₱0</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-3">
                            <span class="text-muted-brand">Add-ons</span>
                            <span id="summaryAddonsPrice" class="fw-semibold">₱0</span>
                        </div>
                        <div class="card brand-card-warm rounded-4 p-3">
                            <div class="d-flex justify-content-between fw-bold fs-5 mb-1">
                                <span>Total</span>
                                <span id="summaryTotal" class="text-chocolate">₱0</span>
                            </div>
                            <div class="d-flex justify-content-between small fw-semibold mb-1">
                                <span>{{ $dpPercent }}% Down Payment</span>
                                <span id="summaryDownPayment">₱0</span>
                            </div>
                            <div class="d-flex justify-content-between small text-muted-brand">
                                <span>{{ $balPercent }}% Balance</span>
                                <span id="summaryBalance">₱0</span>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </form>

        <!-- Mobile Sticky Bottom Running Total Bar -->
        <div class="mobile-total-bar d-lg-none" id="mobileTotalBar">
            <div class="container d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-muted-brand">Estimated Total</div>
                    <div class="fw-bold fs-5 text-chocolate" id="mobileRunningTotal">₱0</div>
                </div>
                <div class="text-end">
                    <div class="small text-muted-brand">{{ $dpPercent }}% Down Payment</div>
                    <div class="fw-semibold" id="mobileDownPayment">₱0</div>
                </div>
            </div>
        </div>

        <!-- Confirmation Screen (Hidden until Step 3 submit) -->
        <section id="bookingConfirmation" class="card brand-card leaf-frame rounded-4 shadow-sm p-4 p-md-5 mx-auto d-none" aria-labelledby="confirm-heading">
            <div class="text-center mb-4">
                <div class="state-panel-icon mx-auto mb-3">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                </div>
                <h2 id="confirm-heading" class="h2 mb-2">Booking Request Received!</h2>
                <p class="text-muted-brand mb-3" id="confirmEventSummary">Your grazing table request has been logged.</p>
                <div class="d-inline-flex flex-wrap align-items-center justify-content-center gap-2">
                    <span class="badge rounded-pill text-bg-light border text-dark fs-6 px-3 py-2">
                        Reference: <strong id="confirmRefNumber">#MBB-2026-0000</strong>
                    </span>
                    <span class="badge rounded-pill status-badge status-badge--pending">
                        <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                        <span>Pending Review</span>
                    </span>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="card brand-card-warm rounded-4 p-4 h-100">
                        <h3 class="h5 mb-2">Next Step: Pending Admin Approval</h3>
                        <p class="small text-muted-brand mb-3">
                            <strong>No payment is required yet.</strong> Our team is reviewing your event date and booking details.
                        </p>
                        <div class="p-3 rounded-3 bg-white border small text-muted-brand">
                            Once approved, we will send you a confirmation email and unlock our GCash / Maya QR code and receipt upload form on the <strong>Booking Tracker</strong> for your <strong>{{ $dpPercent }}% down payment (<span id="confirmDownPayment">₱0</span>)</strong>.
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card brand-card rounded-4 shadow-sm p-4 h-100">
                        <h3 class="h5 mb-2">What Happens Next</h3>
                        <ol class="small text-muted-brand d-flex flex-column gap-2 ps-3 mb-0">
                            <li>We sent a copy of your booking request summary to <strong id="confirmCustomerEmail">your email</strong>.</li>
                            <li>Wait for our approval email before sending your {{ $dpPercent }}% down payment via the <strong>Booking Tracker</strong>.</li>
                            <li>Once your payment receipt is verified, your booking moves to <strong>Confirmed</strong> and locks your date.</li>
                            <li>Ingredient sourcing and prep begin <strong>{{ $prepLeadDays }} days before</strong> your event.</li>
                        </ol>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a class="btn btn-brand" id="confirmTrackLink" href="{{ route('track') }}">Track Booking Status</a>
                <a class="btn btn-brand-outline" href="{{ route('home') }}">Back to Home</a>
                <a class="btn btn-brand-outline" href="{{ route('book') }}">Book Another Event</a>
            </div>
        </section>
    </div>
</main>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const wizard = document.getElementById('bookingWizard');
    if (!wizard) return;

    const availabilityUrl = @json(route('api.availability'));
    const storeUrl = @json(route('api.bookings.store'));
    const trackBaseUrl = @json(route('track'));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const downPaymentRate = parseFloat(wizard.getAttribute('data-down-payment-rate') || '0.5');
    const prepLeadDays = Math.max(0, parseInt(wizard.getAttribute('data-prep-lead-days') || '3', 10) || 0);
    const earliestIso = wizard.getAttribute('data-earliest-date') || '';

    const unavailableMap = {};
    const availabilityCache = {};

    let currentStep = 1;
    const totalSteps = 3;
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const minBookableDate = earliestIso
        ? new Date(earliestIso + 'T00:00:00')
        : new Date(today.getFullYear(), today.getMonth(), today.getDate() + (prepLeadDays > 0 ? prepLeadDays + 1 : 0));

    let calendarViewDate = new Date(minBookableDate.getFullYear(), minBookableDate.getMonth(), 1);
    let selectedDateIso = '';

    const stepPanels = wizard.querySelectorAll('[data-step-panel]');
    const stepperItems = wizard.querySelectorAll('[data-stepper-item]');
    const prevBtn = document.getElementById('bookingPrevBtn');
    const nextBtn = document.getElementById('bookingNextBtn');
    const submitBtn = document.getElementById('bookingSubmitBtn');

    const eventDateInput = document.getElementById('eventDate');
    const eventDateDisplay = document.getElementById('selectedDateDisplay');
    const calendarGrid = document.getElementById('bookingCalendarGrid');
    const calendarMonthLabel = document.getElementById('calendarMonthLabel');
    const calendarPrevMonthBtn = document.getElementById('calendarPrevMonth');
    const calendarNextMonthBtn = document.getElementById('calendarNextMonth');

    function formatPeso(amount) {
        return '₱' + Math.round(amount || 0).toLocaleString('en-PH');
    }

    function formatDisplayDate(iso) {
        if (!iso) return 'Not selected';
        const [y, m, d] = iso.split('-').map(Number);
        const dt = new Date(y, m - 1, d);
        return dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }

    function toIsoDate(dateObj) {
        const y = dateObj.getFullYear();
        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
        const d = String(dateObj.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    async function ensureMonthAvailability(year, monthOneBased) {
        const key = `${year}-${String(monthOneBased).padStart(2, '0')}`;
        if (availabilityCache[key]) return;
        availabilityCache[key] = true;
        try {
            const resp = await fetch(`${availabilityUrl}?year=${year}&month=${monthOneBased}`, {
                headers: { 'Accept': 'application/json' }
            });
            const json = await resp.json();
            const days = json?.data?.days || [];
            days.forEach((d) => {
                if (!d.date) return;
                if (!d.is_available) {
                    unavailableMap[d.date] = d.max_events === 0 ? 'Blocked date' : 'Fully booked';
                } else {
                    delete unavailableMap[d.date];
                }
            });
            renderCalendar();
        } catch (_) {
            // Keep existing availability map on transient network error
        }
    }

    function renderCalendar() {
        if (!calendarGrid || !calendarMonthLabel) return;
        const year = calendarViewDate.getFullYear();
        const month = calendarViewDate.getMonth();
        ensureMonthAvailability(year, month + 1);

        calendarMonthLabel.textContent = calendarViewDate.toLocaleDateString('en-US', {
            month: 'long',
            year: 'numeric',
        });

        const firstDayIndex = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();

        calendarGrid.innerHTML = '';

        for (let i = 0; i < firstDayIndex; i += 1) {
            calendarGrid.appendChild(document.createElement('div'));
        }

        for (let day = 1; day <= daysInMonth; day += 1) {
            const cellDate = new Date(year, month, day);
            const iso = toIsoDate(cellDate);
            const isPast = cellDate < today;
            const isPrepBlocked = !isPast && cellDate < minBookableDate;
            const unavailableReason = unavailableMap[iso] || '';
            const isDisabled = isPast || isPrepBlocked || unavailableReason !== '';

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'calendar-day-btn';
            btn.textContent = String(day);
            btn.setAttribute('data-date', iso);

            if (isDisabled) {
                btn.disabled = true;
                btn.classList.add('is-unavailable');
                btn.title = isPast
                    ? 'Past date'
                    : (isPrepBlocked ? `Prep lead time (${prepLeadDays} days required)` : unavailableReason);
                btn.setAttribute('aria-label', `${formatDisplayDate(iso)} — Unavailable`);
            } else {
                btn.setAttribute('aria-label', `Select ${formatDisplayDate(iso)}`);
                if (iso === selectedDateIso) {
                    btn.classList.add('is-selected');
                    btn.setAttribute('aria-pressed', 'true');
                }
                btn.addEventListener('click', () => {
                    selectedDateIso = iso;
                    eventDateInput.value = iso;
                    eventDateInput.classList.remove('is-invalid');
                    if (eventDateDisplay) eventDateDisplay.textContent = formatDisplayDate(iso);
                    renderCalendar();
                    updateSummary();
                });
            }

            calendarGrid.appendChild(btn);
        }
    }

    calendarPrevMonthBtn?.addEventListener('click', () => {
        calendarViewDate = new Date(calendarViewDate.getFullYear(), calendarViewDate.getMonth() - 1, 1);
        renderCalendar();
    });

    calendarNextMonthBtn?.addEventListener('click', () => {
        calendarViewDate = new Date(calendarViewDate.getFullYear(), calendarViewDate.getMonth() + 1, 1);
        renderCalendar();
    });

    function getSelectedPackage() {
        const checked = wizard.querySelector('input[name="package_id"]:checked');
        if (!checked) return null;
        const card = checked.closest('.package-select-card');
        const paxSelect = card ? card.querySelector('.package-pax-select') : null;
        const baseName = checked.getAttribute('data-package-name') || '';

        if (paxSelect && paxSelect.selectedOptions && paxSelect.selectedOptions[0]) {
            const opt = paxSelect.selectedOptions[0];
            const paxCount = parseInt(opt.getAttribute('data-pax-count') || '0', 10) || 0;
            const tierPrice = parseFloat(opt.getAttribute('data-tier-price') || '0');
            return {
                id: checked.value,
                tierId: parseInt(opt.value, 10) || 0,
                paxCount,
                name: paxCount ? `${baseName} (${paxCount} pax)` : baseName,
                price: tierPrice,
            };
        }
        return null;
    }

    function getSelectedAddons() {
        const addons = [];
        wizard.querySelectorAll('input[name="addons[]"]:checked').forEach((checkbox) => {
            addons.push({
                id: checkbox.value,
                tierId: parseInt(checkbox.getAttribute('data-addon-tier-id') || checkbox.value, 10) || 0,
                name: checkbox.getAttribute('data-addon-name') || '',
                price: parseFloat(checkbox.getAttribute('data-addon-price') || '0'),
            });
        });
        return addons;
    }

    function updateSummary() {
        const pkg = getSelectedPackage();
        const addons = getSelectedAddons();

        wizard.querySelectorAll('.package-select-card').forEach((card) => {
            const radio = card.querySelector('input[type="radio"]');
            card.classList.toggle('is-selected', Boolean(radio && radio.checked));
        });

        const pkgPrice = pkg ? pkg.price : 0;
        const addonsTotal = addons.reduce((sum, item) => sum + item.price, 0);
        const grandTotal = pkgPrice + addonsTotal;
        const downPayment = grandTotal * downPaymentRate;
        const balance = grandTotal - downPayment;

        const eventTypeSelect = document.getElementById('eventType');
        const eventTypeOtherWrap = document.getElementById('eventTypeOtherWrap');
        const eventTypeOtherInput = document.getElementById('eventTypeOther');
        const isOtherType = eventTypeSelect?.value === 'Other';
        if (eventTypeOtherWrap) eventTypeOtherWrap.classList.toggle('d-none', !isOtherType);
        if (!isOtherType && eventTypeOtherInput) eventTypeOtherInput.classList.remove('is-invalid');

        const rawEventType = eventTypeSelect?.value || '';
        const customEventType = eventTypeOtherInput?.value.trim() || '';
        const eventTypeVal = rawEventType === 'Other'
            ? (customEventType ? `Other: ${customEventType}` : 'Other')
            : (rawEventType || 'Not selected');
        const eventTimeVal = document.getElementById('eventTime')?.value || 'Not selected';
        const guestCountVal = pkg && pkg.paxCount > 0 ? String(pkg.paxCount) : '';
        const venueVal = document.getElementById('eventVenue')?.value.trim() || 'Not specified';

        document.getElementById('summaryEventType').textContent = eventTypeVal;
        document.getElementById('summaryEventDate').textContent = formatDisplayDate(selectedDateIso);
        document.getElementById('summaryEventTime').textContent = eventTimeVal || 'Not selected';

        document.getElementById('summaryPackageName').textContent = pkg ? pkg.name : 'Package: Not selected';
        document.getElementById('summaryPackagePrice').textContent = formatPeso(pkgPrice);
        document.getElementById('summaryAddonsPrice').textContent = formatPeso(addonsTotal);
        document.getElementById('summaryTotal').textContent = formatPeso(grandTotal);
        document.getElementById('summaryDownPayment').textContent = formatPeso(downPayment);
        document.getElementById('summaryBalance').textContent = formatPeso(balance);

        const mobileTotal = document.getElementById('mobileRunningTotal');
        const mobileDown = document.getElementById('mobileDownPayment');
        if (mobileTotal) mobileTotal.textContent = formatPeso(grandTotal);
        if (mobileDown) mobileDown.textContent = formatPeso(downPayment);

        document.getElementById('reviewEventSummary').textContent =
            `${eventTypeVal || 'Event'} · ${formatDisplayDate(selectedDateIso)} at ${eventTimeVal || 'TBD'}${guestCountVal ? ` · ${guestCountVal} guests` : ''}`;
        document.getElementById('reviewVenueSummary').textContent = venueVal;
        document.getElementById('reviewPackageLine').textContent = pkg ? `${pkg.name} (${formatPeso(pkgPrice)})` : 'No package selected';
        document.getElementById('reviewAddonsLine').textContent = addons.length > 0
            ? addons.map((a) => `${a.name} (${formatPeso(a.price)})`).join(', ')
            : 'None';
        document.getElementById('reviewTotal').textContent = formatPeso(grandTotal);
        document.getElementById('reviewDownPayment').textContent = formatPeso(downPayment);
        document.getElementById('reviewBalance').textContent = formatPeso(balance);
    }

    function validateStep(stepNumber) {
        let valid = true;
        const panel = wizard.querySelector(`[data-step-panel="${stepNumber}"]`);
        if (!panel) return true;

        if (stepNumber === 1) {
            const requiredIds = ['eventType', 'eventDate', 'eventTime', 'eventVenue'];
            if (document.getElementById('eventType')?.value === 'Other') requiredIds.push('eventTypeOther');
            requiredIds.forEach((id) => {
                const el = document.getElementById(id);
                if (!el) return;
                const fieldValid = el.value.trim() !== '';
                el.classList.toggle('is-invalid', !fieldValid);
                if (!fieldValid) valid = false;
            });
        }

        if (stepNumber === 2) {
            const pkg = getSelectedPackage();
            const pkgFeedback = document.getElementById('packageSelectionFeedback');
            if (!pkg) {
                pkgFeedback?.classList.remove('d-none');
                pkgFeedback?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                window.showMbbToast?.('Please choose a grazing package to continue.', 'danger');
                return false;
            }
            pkgFeedback?.classList.add('d-none');
        }

        if (stepNumber === 3) {
            const requiredIds = ['contactName', 'contactPhone', 'contactEmail'];
            requiredIds.forEach((id) => {
                const el = document.getElementById(id);
                if (!el) return;
                let fieldValid = el.value.trim() !== '';
                if (fieldValid && el.type === 'email') {
                    fieldValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(el.value.trim());
                }
                el.classList.toggle('is-invalid', !fieldValid);
                if (!fieldValid) valid = false;
            });

            const channelCheckboxes = Array.from(wizard.querySelectorAll('input[name="preferred_channels[]"]'));
            const channelFeedback = document.getElementById('preferredChannelFeedback');
            const anyChannelChecked = channelCheckboxes.some((cb) => cb.checked);
            channelCheckboxes.forEach((cb) => cb.classList.toggle('is-invalid', !anyChannelChecked));
            channelFeedback?.classList.toggle('d-none', anyChannelChecked);
            channelFeedback?.classList.toggle('d-block', !anyChannelChecked);
            if (!anyChannelChecked) valid = false;

            const termsCheck = document.getElementById('termsConsent');
            if (termsCheck) {
                termsCheck.classList.toggle('is-invalid', !termsCheck.checked);
                if (!termsCheck.checked) valid = false;
            }
        }

        if (!valid) {
            panel.querySelector('.is-invalid')?.focus();
            window.showMbbToast?.('Please check the highlighted fields before continuing.', 'danger');
        }
        return valid;
    }

    function showStep(stepNumber) {
        currentStep = stepNumber;
        stepPanels.forEach((panel) => {
            const panelStep = parseInt(panel.getAttribute('data-step-panel'), 10);
            panel.classList.toggle('d-none', panelStep !== currentStep);
        });
        stepperItems.forEach((item) => {
            const itemStep = parseInt(item.getAttribute('data-stepper-item'), 10);
            item.classList.toggle('is-active', itemStep === currentStep);
            item.classList.toggle('is-complete', itemStep < currentStep);
        });
        prevBtn.classList.toggle('d-none', currentStep === 1);
        nextBtn.classList.toggle('d-none', currentStep === totalSteps);
        submitBtn.classList.toggle('d-none', currentStep !== totalSteps);

        updateSummary();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    prevBtn.addEventListener('click', () => {
        if (currentStep > 1) showStep(currentStep - 1);
    });
    nextBtn.addEventListener('click', () => {
        if (validateStep(currentStep) && currentStep < totalSteps) showStep(currentStep + 1);
    });

    wizard.addEventListener('change', (event) => {
        if (event.target?.name === 'preferred_channels[]') {
            const boxes = Array.from(wizard.querySelectorAll('input[name="preferred_channels[]"]'));
            if (boxes.some((cb) => cb.checked)) {
                boxes.forEach((cb) => cb.classList.remove('is-invalid'));
                const fb = document.getElementById('preferredChannelFeedback');
                fb?.classList.add('d-none');
                fb?.classList.remove('d-block');
            }
        }
        const paxSelect = event.target.closest?.('.package-pax-select');
        if (paxSelect) {
            const card = paxSelect.closest('.package-select-card');
            const radio = card?.querySelector('input[name="package_id"]');
            const priceEl = card?.querySelector('[data-pkg-price-display]');
            const opt = paxSelect.selectedOptions?.[0];
            if (radio) radio.checked = true;
            if (priceEl && opt) {
                priceEl.textContent = formatPeso(parseFloat(opt.getAttribute('data-tier-price') || '0'));
            }
        }
        if (event.target?.name === 'package_id' || paxSelect) {
            document.getElementById('packageSelectionFeedback')?.classList.add('d-none');
        }
        updateSummary();
    });

    wizard.addEventListener('input', (event) => {
        if (event.target.classList.contains('is-invalid')) {
            event.target.classList.remove('is-invalid');
        }
        updateSummary();
    });

    wizard.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!validateStep(1)) return showStep(1);
        if (!validateStep(2)) return showStep(2);
        if (!validateStep(3)) return;

        const pkg = getSelectedPackage();
        const addons = getSelectedAddons();
        const rawType = document.getElementById('eventType').value;
        const otherType = document.getElementById('eventTypeOther')?.value.trim() || '';
        const displayType = rawType === 'Other' && otherType ? `Other: ${otherType}` : rawType;

        const allergies = Array.from(wizard.querySelectorAll('input[name="allergies[]"]:checked')).map((el) => el.value);
        const notesText = document.getElementById('specialRequests')?.value.trim() || '';
        const channels = Array.from(wizard.querySelectorAll('input[name="preferred_channels[]"]:checked')).map((el) => el.value);
        const combinedRequests = [
            pkg?.paxCount ? `Guests: ${pkg.paxCount}` : '',
            channels.length ? `Preferred channel: ${channels.join(', ')}` : '',
            allergies.length ? `Dietary: ${allergies.join(', ')}` : '',
            notesText,
        ].filter(Boolean).join(' | ');

        const items = [];
        if (pkg && pkg.tierId > 0) {
            items.push({ item_type: 'Package', package_tier_id: pkg.tierId, quantity: 1 });
        }
        addons.forEach((a) => {
            if (a.tierId > 0) items.push({ item_type: 'Addon', addon_tier_id: a.tierId, quantity: 1 });
        });

        const customerEmail = document.getElementById('contactEmail').value.trim();
        const payload = {
            full_name: document.getElementById('contactName').value.trim(),
            phone: document.getElementById('contactPhone').value.trim(),
            email: customerEmail,
            event_type: displayType,
            event_date: selectedDateIso,
            event_time: document.getElementById('eventTime')?.value || null,
            event_location: document.getElementById('eventVenue').value.trim(),
            special_requests: combinedRequests || null,
            items,
        };

        submitBtn.disabled = true;
        try {
            const resp = await fetch(storeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify(payload),
            });
            const json = await resp.json();
            if (!resp.ok || !json.success) {
                throw new Error(json.error || json.message || 'Unable to submit booking request.');
            }

            const created = json.data || {};
            const refNumber = created.reference_code || 'MBB-PENDING';
            const total = Number(created.total_price || ((pkg ? pkg.price : 0) + addons.reduce((s, a) => s + a.price, 0)));
            const downPayment = total * downPaymentRate;

            document.getElementById('confirmRefNumber').textContent = refNumber;
            document.getElementById('confirmEventSummary').textContent = `${displayType} on ${formatDisplayDate(selectedDateIso)}`;
            document.getElementById('confirmDownPayment').textContent = formatPeso(downPayment);
            document.getElementById('confirmCustomerEmail').textContent = customerEmail;
            document.getElementById('confirmTrackLink').href = created.track_url || `${trackBaseUrl}?ref=${encodeURIComponent(refNumber)}&contact=${encodeURIComponent(customerEmail)}`;

            wizard.classList.add('d-none');
            document.getElementById('mobileTotalBar')?.classList.add('d-none');
            document.getElementById('bookingConfirmation')?.classList.remove('d-none');
            window.scrollTo({ top: 0, behavior: 'smooth' });
            window.showMbbToast?.(`Booking request ${refNumber} submitted!`, 'success');
        } catch (err) {
            window.showMbbToast?.(err.message || 'Unable to submit booking request.', 'danger');
        } finally {
            submitBtn.disabled = false;
        }
    });

    renderCalendar();
    showStep(1);
});
</script>
@endpush
