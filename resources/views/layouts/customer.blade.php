@php
    $brand = \App\Models\SiteSetting::current();
    $brandName = $brand->business_name ?: config('app.name');
    $currentPage = $currentPage ?? '';
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' | ' . $brandName : $brandName }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans:wght@400;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <link href="{{ asset('assets/css/tokens.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/components.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/customer.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>

<nav class="navbar navbar-expand-lg customer-navbar sticky-top" aria-label="Customer navigation">
    <div class="container position-relative">
        <a class="brand-logo-link brand-logo-curve" href="{{ route('home') }}" aria-label="{{ $brandName }} Home">
            <img src="{{ asset('assets/images/logo.png') }}" alt="{{ $brandName }}" class="brand-logo-img">
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#customerNavbar"
                aria-controls="customerNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="customerNavbar">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-3">
                <li class="nav-item">
                    <a class="nav-link {{ $currentPage === 'home' ? 'active' : '' }}" @if($currentPage === 'home') aria-current="page" @endif href="{{ route('home') }}">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $currentPage === 'tables' ? 'active' : '' }}" @if($currentPage === 'tables') aria-current="page" @endif href="{{ route('packages') }}">Our Packages</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $currentPage === 'gallery' ? 'active' : '' }}" @if($currentPage === 'gallery') aria-current="page" @endif href="{{ route('gallery') }}">Gallery</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $currentPage === 'about' ? 'active' : '' }}" @if($currentPage === 'about') aria-current="page" @endif href="{{ route('about') }}">About</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $currentPage === 'contact' ? 'active' : '' }}" @if($currentPage === 'contact') aria-current="page" @endif href="{{ route('contact') }}">Contact</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $currentPage === 'loyalty' ? 'active' : '' }}" @if($currentPage === 'loyalty') aria-current="page" @endif href="{{ route('loyalty') }}">Loyalty Card</a>
                </li>
            </ul>
            <div class="d-flex flex-wrap align-items-center gap-2 ms-lg-auto">
                <a class="btn btn-brand-outline btn-nav-track" href="{{ route('track') }}">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <span>Track Your Booking</span>
                </a>
                <a class="btn btn-brand btn-nav-book" href="{{ route('book') }}">
                    <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                    <span>Book Now</span>
                </a>
            </div>
        </div>
    </div>
</nav>

@yield('content')

<footer class="customer-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <a class="brand-logo-link mb-3" href="{{ route('home') }}" aria-label="{{ $brandName }} Home">
                    <img src="{{ asset('assets/images/logo.png') }}" alt="{{ $brandName }}" class="brand-logo-img">
                </a>
                <p class="text-muted-brand mb-0">
                    Handcrafted grazing tables and artisanal platters for weddings, birthdays, corporate events, and intimate gatherings in Calamba, Laguna &amp; nearby areas.
                </p>
            </div>
            <div class="col-6 col-lg-2">
                <h2 class="h6 mb-3">Explore</h2>
                <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><a href="{{ route('packages') }}">Our Grazing Tables</a></li>
                    <li><a href="{{ route('gallery') }}">Gallery</a></li>
                    <li><a href="{{ route('about') }}">About</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h2 class="h6 mb-3">Booking &amp; Support</h2>
                <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                    <li><a href="{{ route('book') }}">Book a Grazing Table</a></li>
                    <li><a href="{{ route('track') }}">Track Your Booking</a></li>
                    <li><a href="{{ route('loyalty') }}">Loyalty Stamp Card</a></li>
                    <li><a href="{{ route('contact') }}">Contact &amp; FAQs</a></li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h2 class="h6 mb-3">Get in Touch</h2>
                <ul class="list-unstyled d-flex flex-column gap-2 text-muted-brand mb-0">
                    <li><i class="bi bi-telephone me-2" aria-hidden="true"></i>{{ $brand->contact_mobile }}</li>
                    <li><i class="bi bi-envelope me-2" aria-hidden="true"></i>{{ $brand->contact_email }}</li>
                    <li><i class="bi bi-geo-alt me-2" aria-hidden="true"></i>{{ $brand->business_address }}</li>
                </ul>
            </div>
        </div>

        <hr class="brand-divider">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small text-muted-brand">
            <span>&copy; {{ date('Y') }} {{ $brandName }}. All rights reserved.</span>
            <a href="{{ route('owner.login') }}" class="text-muted-brand text-decoration-none opacity-75">
                <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Owner Portal
            </a>
        </div>
    </div>
</footer>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="mbbToastStack" style="z-index: 1090;"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script src="{{ asset('assets/js/components.js') }}"></script>
<script>
window.showMbbToast = function (message, type = 'success') {
    const stack = document.getElementById('mbbToastStack');
    if (!stack) return;
    const bg = type === 'danger' ? 'text-bg-danger' : (type === 'warning' ? 'text-bg-warning' : 'text-bg-success');
    const el = document.createElement('div');
    el.className = `toast align-items-center ${bg} border-0 shadow`;
    el.role = 'status';
    el.innerHTML = `<div class="d-flex"><div class="toast-body fw-medium"></div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>`;
    el.querySelector('.toast-body').textContent = message;
    stack.appendChild(el);
    const toast = new bootstrap.Toast(el, { delay: 4200 });
    toast.show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
};
</script>
@stack('scripts')
</body>
</html>
