@php
    $brand = \App\Models\SiteSetting::current();
    $brandName = $brand->business_name ?: config('app.name');
    $activeOwnerNav = $currentPage ?? 'dashboard';
    $topHeading = $ownerPageHeading ?? ($pageTitle ?? 'Dashboard');

    $ownerMenuItems = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-grid-1x2', 'route' => 'owner.dashboard'],
        ['key' => 'bookings', 'label' => 'Bookings', 'icon' => 'bi-journal-check', 'route' => 'owner.bookings'],
        ['key' => 'calendar', 'label' => 'Calendar', 'icon' => 'bi-calendar3', 'route' => 'owner.calendar'],
        ['key' => 'inventory', 'label' => 'Inventory', 'icon' => 'bi-box-seam', 'route' => 'owner.inventory'],
        ['key' => 'packages', 'label' => 'Packages & Add-ons', 'icon' => 'bi-basket2', 'route' => 'owner.packages'],
        ['key' => 'customers', 'label' => 'Customers', 'icon' => 'bi-people', 'route' => 'owner.customers'],
        ['key' => 'loyalty', 'label' => 'Loyalty Scanner', 'icon' => 'bi-qr-code-scan', 'route' => 'owner.loyalty'],
        ['key' => 'payments', 'label' => 'Payments & Expenses', 'icon' => 'bi-cash-stack', 'route' => 'owner.payments'],
        ['key' => 'reports', 'label' => 'Reports', 'icon' => 'bi-bar-chart-line', 'route' => 'owner.reports'],
        ['key' => 'settings', 'label' => 'Settings', 'icon' => 'bi-gear', 'route' => 'owner.settings'],
    ];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $topHeading }} | {{ $brandName }} Owner</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans:wght@400;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <link href="{{ asset('assets/css/tokens.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/components.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/owner.css') }}" rel="stylesheet">
    @livewireStyles
    @stack('styles')
</head>
<body>
<a class="skip-link" href="#owner-main-content">Skip to main content</a>
<div class="owner-shell">
    <!-- Sticky Olive Green Sidebar (static >= lg, offcanvas < lg) -->
    <aside class="owner-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="ownerSidebar" aria-label="Owner navigation">
        <div class="offcanvas-header d-lg-none">
            <span class="font-heading fs-5 text-white">{{ $brandName }}</span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#ownerSidebar" aria-label="Close menu"></button>
        </div>

        <div class="p-3 d-flex flex-column h-100">
            <div class="mb-4 d-none d-lg-block">
                <a class="brand-logo-link" href="{{ route('owner.dashboard') }}" wire:navigate aria-label="{{ $brandName }} Owner Dashboard">
                    <img src="{{ asset('assets/images/logo.png') }}" alt="{{ $brandName }}" class="brand-logo-img brand-logo-img--sidebar">
                </a>
            </div>

            <nav class="d-flex flex-column gap-1" aria-label="Owner sections">
                @foreach($ownerMenuItems as $item)
                    <a class="owner-nav-link {{ $activeOwnerNav === $item['key'] ? 'active' : '' }}"
                       @if($activeOwnerNav === $item['key']) aria-current="page" @endif
                       href="{{ route($item['route']) }}"
                       wire:navigate>
                        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <hr class="border-light opacity-25 my-3">
            <form method="POST" action="{{ route('owner.logout') }}">
                @csrf
                <button type="submit" class="owner-nav-link w-100 border-0 bg-transparent text-start">
                    <i class="bi bi-box-arrow-left" aria-hidden="true"></i>
                    <span>Log Out</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Floating Left Mobile/Tablet Menu Trigger -->
    <button class="btn owner-floating-hamburger d-lg-none" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#ownerSidebar" aria-controls="ownerSidebar"
            aria-label="Open owner menu">
        <i class="bi bi-list fs-4" aria-hidden="true"></i>
    </button>

    <div class="owner-main">
        <header class="owner-topbar">
            <div class="d-flex align-items-center gap-2 flex-grow-1 owner-topbar-title">
                <h1 class="h4 mb-0">{{ $topHeading }}</h1>
            </div>

            <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-auto owner-topbar-actions">
                @persist('owner-notifications')
                    <livewire:owner.notification-bell />
                @endpersist

                <div class="dropdown">
                    <button class="btn btn-brand-outline btn-sm-touch dropdown-toggle" type="button"
                            data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle" aria-hidden="true"></i>
                        <span class="d-none d-sm-inline">{{ auth()->user()?->name ?? 'Owner' }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><a class="dropdown-item py-2" href="{{ route('owner.settings') }}" wire:navigate><i class="bi bi-gear me-2"></i>Settings</a></li>
                        <li><a class="dropdown-item py-2" href="{{ route('home') }}"><i class="bi bi-shop me-2"></i>View Customer Site</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('owner.logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item py-2 text-danger">
                                    <i class="bi bi-box-arrow-left me-2"></i>Log Out
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main id="owner-main-content" class="owner-content">
            @if(session('status'))
                <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4" role="alert">
                    {{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            {{ $slot ?? '' }}
            @yield('content')
        </main>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="mbbToastStack" style="z-index: 1090;"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous" data-navigate-once></script>
<script src="{{ asset('assets/js/components.js') }}" data-navigate-once></script>
@livewireScripts
<script data-navigate-once>
window.showMbbToast = function (message, type = 'success') {
    const stack = document.getElementById('mbbToastStack');
    if (!stack) return;
    const bg = type === 'danger' || type === 'error' ? 'text-bg-danger' : (type === 'warning' ? 'text-bg-warning' : 'text-bg-success');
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

if (!window.__mbbOwnerNavHooksBound) {
    window.__mbbOwnerNavHooksBound = true;

    document.addEventListener('livewire:init', () => {
        Livewire.on('toast', (payload) => {
            const data = Array.isArray(payload) ? payload[0] : payload;
            window.showMbbToast(data?.message || 'Saved.', data?.type || 'success');
        });
    });

    document.addEventListener('livewire:navigating', () => {
        const sidebar = document.getElementById('ownerSidebar');
        if (sidebar && typeof bootstrap !== 'undefined') {
            bootstrap.Offcanvas.getInstance(sidebar)?.hide();
        }
        document.querySelectorAll('.dropdown-menu.show').forEach((menu) => {
            const toggle = menu.parentElement?.querySelector('[data-bs-toggle="dropdown"]');
            if (toggle && typeof bootstrap !== 'undefined') {
                bootstrap.Dropdown.getInstance(toggle)?.hide();
            }
            menu.classList.remove('show');
        });
        document.querySelectorAll('.offcanvas-backdrop').forEach((el) => el.remove());
        document.body.style.removeProperty('overflow');
        document.body.style.removeProperty('padding-right');
    });
}
</script>
@stack('scripts')
</body>
</html>
