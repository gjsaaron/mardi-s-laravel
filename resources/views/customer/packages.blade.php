@extends('layouts.customer')

@section('content')
<main id="main-content" class="py-4 py-md-5">
    <div class="container">
        <div class="text-center mb-4">
            <span class="badge rounded-pill text-bg-light border text-dark mb-2">Curated Grazing Menus</span>
            <h1 class="display-5 mb-2">Our Grazing Table Packages</h1>
            <p class="text-muted-brand mx-auto mb-4" style="max-width: 660px;">
                Choose from our signature grazing sets and Filipino favorites &mdash; each scaled to your guest count and styled fresh at your venue.
            </p>

            <div class="d-flex flex-wrap justify-content-center gap-2" id="packageCategoryFilters" role="tablist">
                <button type="button" class="btn btn-brand btn-sm rounded-pill px-3" data-filter="all">All Packages</button>
                @foreach($categories as $cat)
                    <button type="button" class="btn btn-brand-outline btn-sm rounded-pill px-3" data-filter="{{ $cat }}">{{ $cat }}</button>
                @endforeach
            </div>
        </div>

        <div class="row g-4 mb-5" id="packagesGrid">
            @foreach($packages as $pkg)
                <div class="col-md-6 col-lg-4 package-grid-item" data-category="{{ $pkg['category'] }}">
                    <article class="card overlay-card rounded-4 shadow-sm h-100">
                        <div class="overlay-card-media">
                            <img src="{{ $pkg['image'] }}" alt="{{ $pkg['name'] }}">
                        </div>
                        <div class="overlay-card-scrim" aria-hidden="true"></div>
                        <div class="overlay-card-body">
                            <h2 class="overlay-card-title h4">{{ $pkg['name'] }}</h2>
                            <p class="overlay-card-desc">{{ $pkg['summary'] }}</p>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="overlay-pill overlay-pill--accent">From ₱{{ number_format($pkg['price'], 0) }}</span>
                                <span class="overlay-pill">{{ $pkg['min_guests'] }}–{{ $pkg['max_guests'] }} pax</span>
                                <span class="overlay-pill">{{ $pkg['category'] }}</span>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn-overlay-outline flex-grow-1" href="{{ route('packages.show', $pkg['id']) }}">View Details</a>
                                <a class="btn-overlay-brand flex-grow-1" href="{{ route('book', ['package' => $pkg['id']]) }}">Book Now</a>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        @if($addons->isNotEmpty())
        <section class="mb-5" aria-labelledby="addons-heading">
            <div class="text-center mb-4">
                <h2 id="addons-heading" class="h3 section-heading-rule mb-2">Interactive Event Add-ons</h2>
                <p class="text-muted-brand mb-0">Pair any grazing package with memorable keepsakes and sweet stations.</p>
            </div>
            <div class="row g-4">
                @foreach($addons as $addon)
                    <div class="col-md-6">
                        <div class="card brand-card rounded-4 shadow-sm h-100 p-4">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h3 class="h5 mb-0">{{ $addon->name }}</h3>
                                @if($addon->tiers->isNotEmpty())
                                    <span class="badge rounded-pill text-bg-light border text-dark">
                                        From ₱{{ number_format((float) $addon->tiers->min('price'), 0) }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-muted-brand small mb-3">{{ $addon->description }}</p>
                            <div class="d-flex flex-column gap-2">
                                @foreach($addon->tiers as $tier)
                                    <div class="d-flex justify-content-between align-items-center bg-light rounded-3 px-3 py-2 small">
                                        <span class="fw-medium">{{ $tier->pax_label }}</span>
                                        <span class="fw-bold text-primary-brand">₱{{ number_format((float) $tier->price, 0) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
        @endif

        <section class="card brand-card rounded-4 shadow-sm p-4 p-md-5 text-center">
            <h2 class="h4 mb-2">Planning a Custom Guest Count or Bespoke Theme?</h2>
            <p class="text-muted-brand mb-4">Tell us your celebration vision and we will prepare a custom quotation tailored to your menu &amp; dietary needs.</p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a class="btn btn-brand" href="{{ route('contact') }}#custom-quote">Request Custom Quote</a>
                <a class="btn btn-brand-outline" href="{{ route('book') }}">Start Standard Booking</a>
            </div>
        </section>
    </div>
</main>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const buttons = document.querySelectorAll('#packageCategoryFilters button');
    const items = document.querySelectorAll('.package-grid-item');
    buttons.forEach(btn => {
        btn.addEventListener('click', () => {
            const filter = btn.dataset.filter;
            buttons.forEach(b => {
                b.classList.toggle('btn-brand', b === btn);
                b.classList.toggle('btn-brand-outline', b !== btn);
            });
            items.forEach(item => {
                const match = filter === 'all' || item.dataset.category === filter;
                item.classList.toggle('d-none', !match);
            });
        });
    });
});
</script>
@endpush
