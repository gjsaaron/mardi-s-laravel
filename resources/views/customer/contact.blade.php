@extends('layouts.customer')

@section('content')
<main id="main-content" class="py-4 py-md-5">
    <div class="container">
        <div class="text-center mb-5">
            <span class="badge rounded-pill text-bg-light border text-dark mb-2">We&rsquo;d Love to Hear From You</span>
            <h1 class="display-5 mb-2">Contact &amp; Custom Quotes</h1>
            <p class="text-muted-brand mx-auto mb-0" style="max-width: 620px;">
                Have questions about a custom guest count, venue logistics, or dietary accommodations? Send us a quote request or browse our FAQs below.
            </p>
        </div>

        <div class="row g-4 mb-5">
            <!-- Contact Details Card -->
            <div class="col-lg-4">
                <div class="card brand-card rounded-4 shadow-sm p-4 h-100">
                    <h2 class="h5 mb-3">Direct Contact</h2>
                    <ul class="list-unstyled d-flex flex-column gap-3 mb-4">
                        <li class="d-flex gap-3">
                            <i class="bi bi-telephone fs-5 text-primary-brand" aria-hidden="true"></i>
                            <div>
                                <div class="small text-muted-brand">Mobile / Viber</div>
                                <div class="fw-semibold">{{ $contact['phone'] }}</div>
                            </div>
                        </li>
                        <li class="d-flex gap-3">
                            <i class="bi bi-envelope fs-5 text-primary-brand" aria-hidden="true"></i>
                            <div>
                                <div class="small text-muted-brand">Email</div>
                                <div class="fw-semibold">{{ $contact['email'] }}</div>
                            </div>
                        </li>
                        <li class="d-flex gap-3">
                            <i class="bi bi-geo-alt fs-5 text-primary-brand" aria-hidden="true"></i>
                            <div>
                                <div class="small text-muted-brand">Studio Location</div>
                                <div class="fw-semibold">{{ $contact['location'] }}</div>
                            </div>
                        </li>
                        <li class="d-flex gap-3">
                            <i class="bi bi-clock fs-5 text-primary-brand" aria-hidden="true"></i>
                            <div>
                                <div class="small text-muted-brand">Hours</div>
                                <div class="fw-semibold">{{ $contact['hours'] }}</div>
                            </div>
                        </li>
                    </ul>
                    <a href="{{ route('book') }}" class="btn btn-brand w-100 mt-auto">
                        <i class="bi bi-calendar2-check me-1"></i>Book a Standard Package
                    </a>
                </div>
            </div>

            <!-- Custom Quote Form -->
            <div class="col-lg-8" id="custom-quote">
                <div class="card brand-card rounded-4 shadow-sm p-4 p-md-5">
                    <h2 class="h4 mb-1">Request a Custom Grazing Quote</h2>
                    <p class="text-muted-brand small mb-4">Perfect for 120+ guests, themed corporate tables, or bespoke menu requests.</p>

                    @if(session('quote_created'))
                        @php $qc = session('quote_created'); @endphp
                        <div class="alert alert-success rounded-4 p-4 mb-4">
                            <h3 class="h5 mb-1"><i class="bi bi-check-circle-fill me-2"></i>Custom Quote Request Received!</h3>
                            <p class="mb-2">Your reference code is <strong>{{ $qc['reference_code'] }}</strong> for {{ $qc['event_date'] }}.</p>
                            <a class="btn btn-brand btn-sm" href="{{ route('track', ['ref' => $qc['reference_code'], 'contact' => $qc['contact']]) }}">
                                Track Your Quote Request
                            </a>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger rounded-3 mb-4">
                            <ul class="mb-0 small">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('contact.quote') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="qFullName">Full Name *</label>
                                <input id="qFullName" name="full_name" type="text" class="form-control" value="{{ old('full_name') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="qPhone">Philippine Mobile Number *</label>
                                <input id="qPhone" name="phone" type="tel" class="form-control" placeholder="09XX XXX XXXX" value="{{ old('phone') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="qEmail">Email Address</label>
                                <input id="qEmail" name="email" type="email" class="form-control" placeholder="you@example.com" value="{{ old('email') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="qEventType">Event Type *</label>
                                <select id="qEventType" name="event_type" class="form-select" required>
                                    @foreach($eventTypes as $et)
                                        <option value="{{ $et }}" @selected(old('event_type') === $et)>{{ $et }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium" for="qEventDate">Event Date *</label>
                                <input id="qEventDate" name="event_date" type="date" class="form-control" min="{{ $earliestDate }}" value="{{ old('event_date') }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium" for="qEventTime">Event Time</label>
                                <input id="qEventTime" name="event_time" type="text" class="form-control" placeholder="e.g., 4:00 PM" value="{{ old('event_time') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium" for="qPax">Estimated Guests *</label>
                                <input id="qPax" name="custom_pax_label" type="text" class="form-control" placeholder="e.g., 150 pax" value="{{ old('custom_pax_label') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="qLocation">Event Venue / City *</label>
                                <input id="qLocation" name="event_location" type="text" class="form-control" placeholder="Venue name, City" value="{{ old('event_location') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="qPkgLabel">Preferred Spread Style</label>
                                <input id="qPkgLabel" name="custom_package_label" type="text" class="form-control" placeholder="e.g., Luxe Charcuterie + Donut Wall" value="{{ old('custom_package_label') }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium" for="qNotes">Menu Preferences, Theme &amp; Dietary Notes</label>
                                <textarea id="qNotes" name="special_requests" rows="3" class="form-control" placeholder="Pork-free, nut allergies, floral theme, budget range...">{{ old('special_requests') }}</textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-brand px-4">
                                    <i class="bi bi-send me-1"></i>Submit Custom Quote Request
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- FAQ Accordion -->
        <section aria-labelledby="faq-heading">
            <h2 id="faq-heading" class="h3 text-center mb-4">Frequently Asked Questions</h2>
            <div class="accordion mx-auto" id="contactFaqAccordion" style="max-width: 820px;">
                @foreach($faqs as $idx => $faq)
                    <div class="accordion-item rounded-3 mb-2 border overflow-hidden">
                        <h3 class="accordion-header">
                            <button class="accordion-button {{ $idx > 0 ? 'collapsed' : '' }} fw-semibold" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#{{ $faq['id'] }}">
                                {{ $faq['question'] }}
                            </button>
                        </h3>
                        <div id="{{ $faq['id'] }}" class="accordion-collapse collapse {{ $idx === 0 ? 'show' : '' }}" data-bs-parent="#contactFaqAccordion">
                            <div class="accordion-body text-muted-brand">{{ $faq['answer'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</main>
@endsection
