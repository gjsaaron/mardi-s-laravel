@extends('layouts.customer')

@section('content')
@php $brand = \App\Models\SiteSetting::current(); @endphp
<main id="main-content" class="py-4 py-md-5">
    <div class="container">
        <section class="card brand-card leaf-frame rounded-4 shadow-sm p-4 p-md-5 mb-5">
            <div class="row g-4 align-items-center">
                <div class="col-lg-6">
                    <span class="badge rounded-pill text-bg-light border text-dark mb-2">Our Story</span>
                    <h1 class="display-5 mb-3">Crafted With Warmth, Abundance &amp; Care</h1>
                    <p class="text-muted-brand mb-3">
                        {{ $brand->business_name }} began with a simple joy: bringing people together around a table that feels both welcoming and unforgettable. What started as intimate weekend boards for family milestones in Real, Calamba, Laguna has grown into a full-service grazing table studio serving weddings, birthdays, and corporate gatherings across Laguna and nearby provinces.
                    </p>
                    <p class="text-muted-brand mb-4">
                        Every spread is styled fresh on-site using artisanal cheeses, quality cured meats, seasonal fruits, house-made dips, and botanical accents tailored to your celebration&rsquo;s theme and dietary preferences.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <a class="btn btn-brand" href="{{ route('book') }}">Book a Grazing Table</a>
                        <a class="btn btn-brand-outline" href="{{ route('packages') }}">Explore Packages</a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <img src="{{ asset('assets/images/784816710_122184410456857549_268615103074710830_n.jpg') }}"
                         alt="Mardi &amp; Styling Team at Work"
                         class="img-fluid rounded-4 w-100 object-fit-cover shadow-sm" style="max-height: 400px;">
                </div>
            </div>
        </section>

        <section aria-labelledby="values-heading">
            <h2 id="values-heading" class="h3 text-center mb-4">How We Style Every Table</h2>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card brand-card rounded-4 shadow-sm h-100 p-4 text-center">
                        <div class="state-panel-icon mx-auto mb-3"><i class="bi bi-basket2" aria-hidden="true"></i></div>
                        <h3 class="h5 mb-2">Thoughtful Sourcing</h3>
                        <p class="text-muted-brand mb-0 small">We prep ingredients {{ $brand->prep_lead_days }} days ahead and source fresh fruits, cheeses, and breads right before event day.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card brand-card rounded-4 shadow-sm h-100 p-4 text-center">
                        <div class="state-panel-icon mx-auto mb-3"><i class="bi bi-flower2" aria-hidden="true"></i></div>
                        <h3 class="h5 mb-2">Bespoke Styling</h3>
                        <p class="text-muted-brand mb-0 small">Wooden risers, warm linens, and botanical touches are arranged to match your venue and celebration mood.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card brand-card rounded-4 shadow-sm h-100 p-4 text-center">
                        <div class="state-panel-icon mx-auto mb-3"><i class="bi bi-shield-check" aria-hidden="true"></i></div>
                        <h3 class="h5 mb-2">Food-Safe &amp; Stress-Free</h3>
                        <p class="text-muted-brand mb-0 small">Hygienic preparation, chilled transport, and on-time setup 1.5–2 hours before your guests arrive.</p>
                    </div>
                </div>
            </div>
        </section>
    </div>
</main>
@endsection
