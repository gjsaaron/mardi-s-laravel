@extends('layouts.customer')

@section('content')
<main id="main-content">
    <!-- Full-Bleed Photo Hero -->
    <section class="hero-banner" aria-labelledby="hero-heading">
        <div class="hero-bg-slideshow" aria-hidden="true">
            <div class="hero-bg-slide is-active" style="background-image: url('{{ asset('assets/images/810485538_122186980874857549_5039151431941602299_n.jpg') }}');"></div>
            <div class="hero-bg-slide" style="background-image: url('{{ asset('assets/images/784351570_122184498842857549_8262113574241140221_n.jpg') }}');"></div>
            <div class="hero-bg-slide" style="background-image: url('{{ asset('assets/images/785080722_122184498818857549_540331355982003667_n.jpg') }}');"></div>
            <div class="hero-bg-slide" style="background-image: url('{{ asset('assets/images/778972730_122184408254857549_8574675546209530012_n.jpg') }}');"></div>
            <div class="hero-bg-slide" style="background-image: url('{{ asset('assets/images/786898999_122184498866857549_3169844674580341687_n.jpg') }}');"></div>
            <div class="hero-bg-overlay"></div>
        </div>
        <div class="hero-leaf-art" aria-hidden="true"></div>
        <div class="container">
            <div class="hero-banner-content">
                <h1 id="hero-heading" class="hero-banner-title">
                    Mardi&rsquo;s<br>Bites and Bliss
                </h1>
                <p class="hero-banner-subtitle">
                    Elevate your celebration with a custom grazing table &mdash; perfect for weddings, birthdays, corporate events, or intimate gatherings.
                </p>
                <a class="btn btn-hero" href="{{ route('book') }}">
                    <span>Book a Grazing Table</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Highlights Strip -->
    <section class="py-5" aria-label="Why choose us">
        <div class="container">
            <div class="row g-4">
                @foreach($highlights as $hl)
                    <div class="col-sm-6 col-lg-3">
                        <div class="card brand-card rounded-4 shadow-sm h-100 p-4 text-center">
                            <div class="state-panel-icon mx-auto mb-3">
                                <i class="bi {{ $hl['icon'] }}" aria-hidden="true"></i>
                            </div>
                            <h2 class="h5 mb-2">{{ $hl['title'] }}</h2>
                            <p class="text-muted-brand mb-0 small">{{ $hl['description'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Featured Packages -->
    <section class="pb-5" aria-labelledby="featured-packages-heading">
        <div class="container">
            <div class="text-center mb-4">
                <h2 id="featured-packages-heading" class="h2 section-heading-rule mb-2">Signature Grazing Packages</h2>
                <p class="text-muted-brand mb-0">Curated menus styled fresh on-site for effortless hosting.</p>
            </div>
            <div class="row g-4">
                @foreach($featuredPackages as $pkg)
                    <div class="col-md-6 col-lg-4">
                        <article class="card overlay-card rounded-4 shadow-sm h-100">
                            <div class="overlay-card-media">
                                <img src="{{ $pkg['image'] }}" alt="{{ $pkg['name'] }}">
                            </div>
                            <div class="overlay-card-scrim" aria-hidden="true"></div>
                            <div class="overlay-card-body">
                                <h3 class="overlay-card-title h4">{{ $pkg['name'] }}</h3>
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
            <div class="text-center mt-4">
                <a class="btn btn-brand-outline" href="{{ route('packages') }}">
                    <span>View All Packages &amp; Add-ons</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Recent Celebrations Marquee -->
    <div class="container">
        <section class="mb-3" aria-labelledby="gallery-preview-heading">
            <div class="text-center mb-0">
                <h2 id="gallery-preview-heading" class="h2 section-heading-rule mb-2">Recent Celebrations</h2>
                <p class="text-muted-brand mb-0">A glimpse of tables styled across Laguna &amp; nearby provinces.</p>
            </div>
        </section>
    </div>

    <div class="celebrations-marquee mb-4" role="region" aria-roledescription="carousel" aria-label="Recent Celebrations">
        <div class="celebrations-marquee-track">
            @foreach($galleryItems as $item)
                <div class="celebrations-marquee-item">
                    <article class="card overlay-card overlay-card--compact rounded-4 shadow-sm h-100">
                        <div class="overlay-card-media"><img src="{{ $item['image'] }}" alt="{{ $item['title'] }}"></div>
                        <div class="overlay-card-scrim" aria-hidden="true"></div>
                        <div class="overlay-card-body">
                            <h3 class="overlay-card-title h5">{{ $item['title'] }}</h3>
                            <p class="overlay-card-desc">{{ $item['caption'] }}</p>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="overlay-pill overlay-pill--accent">{{ $item['category'] }}</span>
                                <span class="overlay-pill">{{ $item['guests'] }}</span>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
            @foreach($galleryItems as $item)
                <div class="celebrations-marquee-item" aria-hidden="true">
                    <article class="card overlay-card overlay-card--compact rounded-4 shadow-sm h-100">
                        <div class="overlay-card-media"><img src="{{ $item['image'] }}" alt="{{ $item['title'] }}"></div>
                        <div class="overlay-card-scrim" aria-hidden="true"></div>
                        <div class="overlay-card-body">
                            <h3 class="overlay-card-title h5">{{ $item['title'] }}</h3>
                            <p class="overlay-card-desc">{{ $item['caption'] }}</p>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="overlay-pill overlay-pill--accent">{{ $item['category'] }}</span>
                                <span class="overlay-pill">{{ $item['guests'] }}</span>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </div>

    <div class="container pb-4">
        <div class="text-center mb-5">
            <a class="btn btn-brand-outline" href="{{ route('gallery') }}">
                <span>Open Full Gallery</span>
                <i class="bi bi-images" aria-hidden="true"></i>
            </a>
        </div>

        <!-- Testimonials -->
        <section class="mb-5" aria-labelledby="testimonials-heading">
            <div class="text-center mb-4">
                <h2 id="testimonials-heading" class="h2 section-heading-rule mb-2">Loved by Hosts &amp; Guests</h2>
                <p class="text-muted-brand mb-0">Real stories from weddings, birthdays, and office socials.</p>
            </div>
            <div class="row g-4">
                @foreach($testimonials as $t)
                    <div class="col-md-4">
                        <div class="card brand-card rounded-4 shadow-sm h-100 p-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="text-warning mb-2" aria-label="5 out of 5 stars">
                                    <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                                </div>
                                <p class="mb-3">&ldquo;{{ $t['quote'] }}&rdquo;</p>
                            </div>
                            <div class="border-top pt-3">
                                <div class="fw-semibold">{{ $t['name'] }}</div>
                                <div class="small text-muted-brand">{{ $t['event'] }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Loyalty CTA Banner -->
        <section class="card brand-card leaf-frame rounded-4 shadow-sm p-4 p-md-5 mb-4 text-center">
            <span class="badge rounded-pill text-bg-light border text-dark mb-2 mx-auto">Scan-to-Stamp Rewards</span>
            <h2 class="h3 mb-2">Collect Stamps &amp; Unlock Exclusive Rewards</h2>
            <p class="text-muted-brand mb-4 mx-auto" style="max-width: 600px;">
                Every event or catering order earns digital stamps on your Mardi&rsquo;s Loyalty Card. No app needed &mdash; just save your QR pass on your phone!
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a class="btn btn-brand" href="{{ route('loyalty') }}">
                    <i class="bi bi-qr-code me-1" aria-hidden="true"></i>Open My Loyalty Card
                </a>
                <a class="btn btn-brand-outline" href="{{ route('book') }}">
                    <i class="bi bi-calendar2-check me-1" aria-hidden="true"></i>Book an Event
                </a>
            </div>
        </section>
    </div>
</main>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const slides = document.querySelectorAll('.hero-bg-slide');
    if (slides.length <= 1) return;
    let idx = 0;
    setInterval(() => {
        slides[idx].classList.remove('is-active');
        idx = (idx + 1) % slides.length;
        slides[idx].classList.add('is-active');
    }, 4500);
});
</script>
@endpush
