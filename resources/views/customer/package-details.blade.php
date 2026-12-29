@extends('layouts.customer')

@section('content')
<main id="main-content" class="py-4 py-md-5">
    <div class="container">
        <nav aria-label="Breadcrumb" class="mb-3">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('packages') }}">Our Packages</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $package->name }}</li>
            </ol>
        </nav>

        <div class="row g-4 align-items-start mb-5">
            <!-- Photos -->
            <div class="col-lg-6">
                <div class="card brand-card rounded-4 shadow-sm overflow-hidden mb-3">
                    <img id="pkgMainPhoto" src="{{ $images['hero'] }}" alt="{{ $package->name }}"
                         class="w-100 object-fit-cover" style="height: 380px;">
                </div>
                @php
                    $allPhotos = array_values(array_unique(array_merge([$images['hero']], $images['gallery'])));
                @endphp
                @if(count($allPhotos) > 1)
                    <div class="row g-2">
                        @foreach($allPhotos as $idx => $photo)
                            <div class="col-3">
                                <button type="button" class="btn p-0 border-0 w-100 rounded-3 overflow-hidden pkg-thumb-btn {{ $idx === 0 ? 'ring-active' : '' }}"
                                        data-src="{{ $photo }}">
                                    <img src="{{ $photo }}" alt="{{ $package->name }} photo {{ $idx + 1 }}"
                                         class="w-100 object-fit-cover" style="height: 76px;">
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Details & Tiers -->
            <div class="col-lg-6">
                <div class="card brand-card rounded-4 shadow-sm p-4 p-md-5">
                    <span class="badge rounded-pill text-bg-light border text-dark mb-2 align-self-start">Grazing Package</span>
                    <h1 class="h2 mb-2">{{ $package->name }}</h1>
                    <p class="text-muted-brand mb-4">{{ $package->description }}</p>

                    <h2 class="h6 text-uppercase text-muted-brand mb-2">Guest Count Tiers</h2>
                    <div class="d-flex flex-column gap-2 mb-4">
                        @foreach($package->tiers as $tier)
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border rounded-3 px-3 py-2 bg-light">
                                <div>
                                    <div class="fw-semibold">{{ $tier->pax_count }} pax</div>
                                    <div class="small text-muted-brand">Curated spread for up to {{ $tier->pax_count }} guests</div>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="fw-bold fs-5">₱{{ number_format((float) $tier->price, 0) }}</span>
                                    <a href="{{ route('book', ['package' => $package->id, 'tier' => $tier->id]) }}"
                                       class="btn btn-brand btn-sm rounded-pill px-3">
                                        Book Tier
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <h2 class="h6 text-uppercase text-muted-brand mb-2">What&rsquo;s Included</h2>
                    <ul class="list-unstyled d-flex flex-column gap-2 mb-4">
                        @foreach($package->inclusionsList() as $inc)
                            <li class="d-flex align-items-start gap-2 small">
                                <i class="bi bi-check-circle-fill text-success mt-1" aria-hidden="true"></i>
                                <span>{{ $inc }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('book', ['package' => $package->id]) }}" class="btn btn-brand flex-grow-1">
                            <i class="bi bi-calendar2-check me-1"></i>Book {{ $package->name }}
                        </a>
                        <a href="{{ route('contact') }}#custom-quote" class="btn btn-brand-outline">
                            Request Custom Pax
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const mainImg = document.getElementById('pkgMainPhoto');
    document.querySelectorAll('.pkg-thumb-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            if (mainImg && btn.dataset.src) {
                mainImg.src = btn.dataset.src;
            }
        });
    });
});
</script>
@endpush
