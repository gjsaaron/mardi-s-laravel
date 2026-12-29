<div class="dropdown" wire:poll.30s>
    <button class="btn btn-brand-outline btn-sm-touch position-relative" type="button"
            data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
        <i class="bi bi-bell" aria-hidden="true"></i>
        @if($unreadCount > 0)
            <span class="badge rounded-pill bg-danger ms-1">{{ $unreadCount }}</span>
        @endif
    </button>
    <div class="dropdown-menu dropdown-menu-end shadow-lg owner-notif-menu p-0" style="min-width: 320px; max-width: 380px;">
        <div class="owner-notif-header d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
            <span class="fw-semibold small">Reminders &amp; Alerts</span>
            @if($unreadCount > 0)
                <button type="button" wire:click="markAllRead" class="btn btn-link btn-sm p-0 text-decoration-none small">
                    Mark all read
                </button>
            @endif
        </div>
        <div style="max-height: 360px; overflow-y: auto;">
            @forelse($notifications as $n)
                <div class="px-3 py-2 border-bottom small {{ $n->is_read ? 'opacity-75' : 'bg-light' }}">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="fw-semibold">{{ $n->title }}</div>
                        @if(! $n->is_read)
                            <button type="button" wire:click="markRead({{ $n->id }})" class="btn btn-link btn-sm p-0 text-muted" title="Mark read">
                                <i class="bi bi-check2"></i>
                            </button>
                        @endif
                    </div>
                    <div class="text-muted-brand">{{ $n->message }}</div>
                    <div class="d-flex justify-content-between align-items-center mt-1">
                        <span class="text-muted" style="font-size: 11px;">{{ $n->created_at?->diffForHumans() }}</span>
                        @if($n->related_booking_id)
                            <a href="{{ route('owner.bookings.show', $n->related_booking_id) }}" wire:navigate class="small text-decoration-none fw-medium">Open &rarr;</a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-3 py-4 text-center small text-muted-brand">You&rsquo;re all caught up!</div>
            @endforelse
        </div>
    </div>
</div>
