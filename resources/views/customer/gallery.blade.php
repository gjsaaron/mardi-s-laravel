@extends('layouts.customer')

@section('content')
<main id="main-content" class="py-4 py-md-5">
    <div class="container">
        <div class="text-center mb-4">
            <span class="badge rounded-pill text-bg-light border text-dark mb-2">Styled Celebrations</span>
            <h1 class="display-5 mb-2">Event Gallery</h1>
            <p class="text-muted-brand mx-auto mb-4" style="max-width: 620px;">
                Explore real grazing tables styled for garden weddings, milestone birthdays, bridal showers, and corporate events.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-2" id="galleryFilters">
                <button type="button" class="btn btn-brand btn-sm rounded-pill px-3" data-filter="all">All</button>
                @foreach($categories as $cat)
                    <button type="button" class="btn btn-brand-outline btn-sm rounded-pill px-3" data-filter="{{ $cat }}">{{ $cat }}</button>
                @endforeach
            </div>
        </div>

        <div class="row g-4" id="galleryGrid">
            @foreach($galleryItems as $item)
                <div class="col-md-6 col-lg-4 gallery-grid-item" data-category="{{ $item['category'] }}">
                    <article class="card overlay-card rounded-4 shadow-sm h-100" role="button" tabindex="0"
                             data-gallery-open
                             data-title="{{ $item['title'] }}"
                             data-caption="{{ $item['caption'] }}"
                             data-category="{{ $item['category'] }}"
                             data-guests="{{ $item['guests'] }}"
                             data-image="{{ $item['image'] }}">
                        <div class="overlay-card-media">
                            <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}">
                        </div>
                        <div class="overlay-card-scrim" aria-hidden="true"></div>
                        <div class="overlay-card-body">
                            <h2 class="overlay-card-title h5">{{ $item['title'] }}</h2>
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

    <!-- Lightbox Modal -->
    <div class="modal fade" id="galleryLightbox" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content rounded-4 overflow-hidden border-0">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="lightboxTitle"></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <img id="lightboxImage" src="" alt="" class="w-100 object-fit-cover" style="max-height: 520px;">
                    <div class="p-4">
                        <div class="d-flex gap-2 mb-2">
                            <span class="badge text-bg-secondary" id="lightboxCategory"></span>
                            <span class="badge text-bg-light border text-dark" id="lightboxGuests"></span>
                        </div>
                        <p class="mb-0 text-muted-brand" id="lightboxCaption"></p>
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
    const buttons = document.querySelectorAll('#galleryFilters button');
    const items = document.querySelectorAll('.gallery-grid-item');
    buttons.forEach(btn => {
        btn.addEventListener('click', () => {
            const filter = btn.dataset.filter;
            buttons.forEach(b => {
                b.classList.toggle('btn-brand', b === btn);
                b.classList.toggle('btn-brand-outline', b !== btn);
            });
            items.forEach(el => el.classList.toggle('d-none', filter !== 'all' && el.dataset.category !== filter));
        });
    });

    const modalEl = document.getElementById('galleryLightbox');
    const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
    document.querySelectorAll('[data-gallery-open]').forEach(card => {
        card.addEventListener('click', () => {
            if (!modal) return;
            document.getElementById('lightboxTitle').textContent = card.dataset.title || '';
            document.getElementById('lightboxCaption').textContent = card.dataset.caption || '';
            document.getElementById('lightboxCategory').textContent = card.dataset.category || '';
            document.getElementById('lightboxGuests').textContent = card.dataset.guests || '';
            const img = document.getElementById('lightboxImage');
            img.src = card.dataset.image || '';
            img.alt = card.dataset.title || '';
            modal.show();
        });
    });
});
</script>
@endpush
