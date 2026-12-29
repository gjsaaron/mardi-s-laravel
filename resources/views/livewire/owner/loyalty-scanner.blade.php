<div>
    <!-- Editorial Botanical Hero Banner -->
    <section class="loyalty-admin-banner leaf-frame p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 position-relative" style="z-index: 2;">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="loyalty-status-chip">
                        <span class="loyalty-status-chip-dot" aria-hidden="true"></span>
                        <span>{{ $program->program_name }} &middot; {{ $program->is_active ? 'Active' : 'Paused' }}</span>
                    </span>
                    <span class="small text-muted-brand fw-medium">{{ $program->stamps_required }} stamps &rarr; {{ $program->reward_title }}</span>
                </div>
                <p class="text-muted-brand mb-0 small" style="max-width: 640px;">
                    Scan a guest&rsquo;s digital QR pass with your camera, upload a QR screenshot, or search by code, phone, or booking reference to stamp and redeem rewards.
                </p>
            </div>
            <a href="{{ route('loyalty') }}" target="_blank" class="btn btn-brand-outline btn-sm-touch text-nowrap">
                <i class="bi bi-box-arrow-up-right me-1"></i>Customer Card Page
            </a>
        </div>
    </section>

    <!-- 4 KPI Medallions -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="loyalty-kpi-card loyalty-kpi-card--olive h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="loyalty-kpi-label">Active Cards</div>
                        <div class="loyalty-kpi-value text-dark">{{ $kpis['active_cards'] }}</div>
                        <div class="small text-muted-brand">Enrolled members</div>
                    </div>
                    <span class="loyalty-kpi-icon loyalty-kpi-icon--olive" aria-hidden="true"><i class="bi bi-person-vcard"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="loyalty-kpi-card loyalty-kpi-card--golden h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="loyalty-kpi-label">Stamps Issued</div>
                        <div class="loyalty-kpi-value text-olive">{{ $kpis['total_stamps_issued'] }}</div>
                        <div class="small text-muted-brand">{{ $kpis['stamps_today'] }} stamped today</div>
                    </div>
                    <span class="loyalty-kpi-icon loyalty-kpi-icon--golden" aria-hidden="true"><i class="bi bi-patch-check-fill"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="loyalty-kpi-card loyalty-kpi-card--amber h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="loyalty-kpi-label">Rewards Ready</div>
                        <div class="loyalty-kpi-value text-golden">{{ $kpis['total_rewards_available'] }}</div>
                        <div class="small text-muted-brand">{{ $kpis['members_with_reward'] }} member(s) ready</div>
                    </div>
                    <span class="loyalty-kpi-icon loyalty-kpi-icon--amber" aria-hidden="true"><i class="bi bi-gift-fill"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="loyalty-kpi-card loyalty-kpi-card--chocolate h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="loyalty-kpi-label">Redeemed</div>
                        <div class="loyalty-kpi-value text-chocolate">{{ $kpis['total_rewards_redeemed'] }}</div>
                        <div class="small text-muted-brand">Claimed perks</div>
                    </div>
                    <span class="loyalty-kpi-icon loyalty-kpi-icon--chocolate" aria-hidden="true"><i class="bi bi-trophy-fill"></i></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Split Workspace: Left QR Scanner & Lookup | Right Active Member Pass & Actions -->
    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card brand-card rounded-4 shadow-sm p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="h5 mb-0"><i class="bi bi-qr-code-scan me-2"></i>QR Scanner &amp; Lookup</h3>
                    <div class="form-check form-switch mb-0">
                        <input id="quickAutoStampSwitch" type="checkbox" wire:model.live="quickAutoStamp" class="form-check-input">
                        <label for="quickAutoStampSwitch" class="form-check-label small fw-medium">Auto-Stamp +1</label>
                    </div>
                </div>

                <!-- Camera Viewport (wire:ignore so Livewire morphing never kills the camera stream) -->
                <div wire:ignore class="mb-3">
                    <div class="loyalty-scanner-frame rounded-4 overflow-hidden position-relative bg-dark text-white d-flex align-items-center justify-content-center" style="min-height: 230px;">
                        <div id="ownerQrReader" class="w-100"></div>
                        <div id="ownerQrPlaceholder" class="text-center p-4">
                            <i class="bi bi-camera-video fs-1 opacity-50 d-block mb-2"></i>
                            <div class="small opacity-75">Tap &ldquo;Start Camera&rdquo; to scan a customer&rsquo;s digital QR pass.</div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <button type="button" id="startCameraBtn" class="btn btn-brand btn-sm flex-grow-1">
                            <i class="bi bi-camera me-1"></i>Start Camera
                        </button>
                        <button type="button" id="stopCameraBtn" class="btn btn-outline-danger btn-sm d-none">
                            <i class="bi bi-stop-circle me-1"></i>Stop
                        </button>
                        <label class="btn btn-brand-outline btn-sm mb-0" style="cursor: pointer;">
                            <i class="bi bi-image me-1"></i>Scan QR Image
                            <input type="file" id="scanQrFileInput" accept="image/*" class="d-none">
                        </label>
                    </div>
                </div>

                <hr class="my-3">
                <form wire:submit="lookupCard" class="d-flex flex-column gap-2">
                    <label class="form-label small fw-medium mb-0">Manual / USB Scanner Lookup</label>
                    <div class="input-group">
                        <input type="text" wire:model="lookupInput" class="form-control" placeholder="Card code, 09XX phone, email, or name...">
                        <button type="submit" class="btn btn-brand">Find</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Right: Loaded Member Pass & Stamp Desk -->
        <div class="col-lg-7">
            <div class="card brand-card rounded-4 shadow-sm p-4 h-100">
                @if($activeCard)
                    @php
                        $req = max(1, (int) $program->stamps_required);
                        $stamps = (int) $activeCard->current_stamps;
                    @endphp
                    <div class="loyalty-active-pass rounded-4 p-4 mb-4 text-white" style="background: linear-gradient(135deg, #5A5E34 0%, #3F4222 100%);">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                            <div>
                                <div class="small opacity-75 font-monospace">{{ $activeCard->card_code }}</div>
                                <h3 class="h4 mb-0 text-white">{{ $activeCard->customer?->full_name }}</h3>
                                <div class="small opacity-75">{{ $activeCard->customer?->phone_raw }}</div>
                            </div>
                            <div class="text-end">
                                <span class="badge rounded-pill text-bg-light text-dark fs-6 px-3">{{ $stamps }} / {{ $req }}</span>
                                <div class="mt-2">
                                    <button type="button" wire:click="showMemberQr('{{ $activeCard->card_code }}', '{{ addslashes($activeCard->customer?->full_name ?? '') }}')" class="btn btn-sm btn-outline-light rounded-pill">
                                        <i class="bi bi-qr-code me-1"></i>Show QR
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- 5-Across Single-Row Stamp Strip -->
                        <div class="d-grid gap-2 mb-2" style="grid-template-columns: repeat({{ min(10, $req) }}, minmax(0, 1fr));">
                            @for($i = 1; $i <= $req; $i++)
                                <div class="rounded-3 py-2 text-center {{ $i <= $stamps ? 'bg-warning text-dark fw-bold' : 'bg-white bg-opacity-10 text-white-50' }}">
                                    <i class="bi {{ $i <= $stamps ? 'bi-patch-check-fill' : 'bi-circle' }} d-block"></i>
                                    <span style="font-size: 11px;">{{ $i }}</span>
                                </div>
                            @endfor
                        </div>
                        <div class="small opacity-75">
                            Lifetime Stamps: <strong>{{ $activeCard->lifetime_stamps }}</strong> &middot;
                            Rewards Ready: <strong class="text-warning">{{ $activeCard->rewards_available }}</strong> &middot;
                            Redeemed: <strong>{{ $activeCard->rewards_redeemed }}</strong>
                        </div>
                    </div>

                    <!-- Stamp Controls -->
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-xl-5">
                            <label class="form-label small fw-medium mb-1">Stamps to Add</label>
                            <div class="d-flex flex-wrap gap-1">
                                @foreach([1, 2, 3, 5] as $qty)
                                    <button type="button" wire:click="$set('stampAmount', {{ $qty }})"
                                            class="btn btn-sm flex-grow-1 px-2 {{ $stampAmount === $qty ? 'btn-brand' : 'btn-brand-outline' }}"
                                            style="min-width: 48px;">
                                        +{{ $qty }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-12 col-xl-7">
                            <label class="form-label small fw-medium mb-1">Link to Booking (optional)</label>
                            <select wire:model="selectedBookingId" class="form-select" style="height: 44px;">
                                <option value="">Walk-in / General Visit</option>
                                @foreach($eligibleBookings as $eb)
                                    <option value="{{ $eb->id }}">{{ $eb->reference_code }} ({{ $eb->event_date?->format('M j') }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="input-group">
                                <input type="text" wire:model="stampNotes" class="form-control" placeholder="Optional note (e.g., Wedding grazing setup)">
                                <button type="button" wire:click="stampActiveCard" class="btn btn-brand px-4">
                                    <i class="bi bi-patch-plus me-1"></i>Stamp Card (+{{ $stampAmount }})
                                </button>
                            </div>
                        </div>
                    </div>

                    @if($activeCard->rewards_available > 0)
                        <div class="alert alert-warning rounded-4 p-3 mb-3">
                            <div class="fw-bold mb-2"><i class="bi bi-gift-fill me-1"></i>{{ $activeCard->rewards_available }} Reward(s) Ready to Redeem!</div>
                            <div class="input-group input-group-sm">
                                <input type="text" wire:model="redeemNotes" class="form-control" placeholder="Redemption notes (e.g., 10% off MBB-2026-0012)">
                                <button type="button" wire:click="redeemActiveReward" class="btn btn-dark">Redeem 1 Reward</button>
                            </div>
                        </div>
                    @endif

                    <!-- Undo / Adjust -->
                    <details class="small border-top pt-3">
                        <summary class="text-muted-brand fw-medium" style="cursor: pointer;">Undo or Manually Adjust Stamps</summary>
                        <div class="row g-2 mt-2">
                            <div class="col-3"><input type="number" wire:model="adjustDelta" class="form-control form-control-sm" placeholder="-1"></div>
                            <div class="col-6"><input type="text" wire:model="adjustNotes" class="form-control form-control-sm" placeholder="Reason for correction"></div>
                            <div class="col-3"><button type="button" wire:click="adjustActiveStamps" class="btn btn-outline-danger btn-sm w-100">Apply</button></div>
                        </div>
                    </details>
                @else
                    <div class="text-center py-5 my-auto">
                        <div class="state-panel-icon mx-auto mb-3"><i class="bi bi-qr-code-scan"></i></div>
                        <h3 class="h5 mb-1">Ready to Scan a Loyalty Pass</h3>
                        <p class="small text-muted-brand mb-0">Scan a customer&rsquo;s QR code on the left or click any member below to add stamps or redeem rewards.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Bottom Tabs: Members / Audit Log / Program Rules -->
    <div class="card brand-card rounded-4 shadow-sm p-4">
        <ul class="nav nav-pills gap-2 mb-4">
            <li class="nav-item"><button type="button" wire:click="$set('activeTab', 'members')" class="nav-link {{ $activeTab === 'members' ? 'active bg-dark' : 'text-dark border' }}">Loyalty Members</button></li>
            <li class="nav-item"><button type="button" wire:click="$set('activeTab', 'audit')" class="nav-link {{ $activeTab === 'audit' ? 'active bg-dark' : 'text-dark border' }}">Recent Audit Log</button></li>
            <li class="nav-item"><button type="button" wire:click="$set('activeTab', 'rules')" class="nav-link {{ $activeTab === 'rules' ? 'active bg-dark' : 'text-dark border' }}">Program Rules</button></li>
        </ul>

        @if($activeTab === 'members')
            <div class="row g-2 mb-3 align-items-center">
                <div class="col-md-5"><input type="search" wire:model.live.debounce.300ms="memberSearch" class="form-control form-control-sm" placeholder="Filter member name, phone, or card code..."></div>
                <div class="col-md-4">
                    <div class="form-check">
                        <input id="onlyRewardsChk" type="checkbox" wire:model.live="onlyWithRewards" class="form-check-input">
                        <label for="onlyRewardsChk" class="form-check-label small">Has unclaimed rewards only</label>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light"><tr><th>Member</th><th>Card Code</th><th>Progress</th><th>Rewards Ready</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                        @forelse($members as $m)
                            <tr>
                                <td><strong>{{ $m->customer?->full_name }}</strong><div class="text-muted-brand">{{ $m->customer?->phone_raw }}</div></td>
                                <td class="font-monospace">{{ $m->card_code }}</td>
                                <td><strong>{{ $m->current_stamps }} / {{ $program->stamps_required }}</strong> <span class="text-muted-brand">({{ $m->lifetime_stamps }} total)</span></td>
                                <td><span class="badge {{ $m->rewards_available > 0 ? 'text-bg-warning' : 'text-bg-light border text-dark' }}">{{ $m->rewards_available }}</span></td>
                                <td class="text-end">
                                    <button type="button" wire:click="loadMemberByCode('{{ $m->card_code }}')" class="btn btn-brand btn-sm">Open</button>
                                    <button type="button" wire:click="showMemberQr('{{ $m->card_code }}', '{{ addslashes($m->customer?->full_name ?? '') }}')" class="btn btn-brand-outline btn-sm"><i class="bi bi-qr-code"></i></button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted-brand py-4">No loyalty cards enrolled yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($members->hasPages())
                <div class="mt-3">{{ $members->links() }}</div>
            @endif
        @elseif($activeTab === 'audit')
            <div class="table-responsive">
                <table class="table table-sm align-middle small mb-0">
                    <thead class="table-light"><tr><th>Time</th><th>Member</th><th>Event</th><th>Change</th><th>Source &amp; Notes</th></tr></thead>
                    <tbody>
                        @forelse($auditLog as $ev)
                            <tr>
                                <td class="text-nowrap">{{ $ev->created_at?->format('M j, g:i A') }}</td>
                                <td>{{ $ev->card?->customer?->full_name }}</td>
                                <td><span class="badge text-bg-light border text-dark">{{ $ev->event_type }}</span></td>
                                <td class="fw-semibold">{{ $ev->stamps_delta !== 0 ? ($ev->stamps_delta > 0 ? '+' : '') . $ev->stamps_delta . ' stamp(s)' : $ev->rewards_delta . ' reward' }}</td>
                                <td class="text-muted-brand">{{ $ev->user?->name ?? 'Owner' }} @if($ev->note) &middot; {{ $ev->note }} @endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted-brand py-4">No stamp activity yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <form wire:submit="saveProgramRules" class="row g-3" style="max-width: 680px;">
                <div class="col-md-8"><label class="form-label small fw-medium">Program Name</label><input type="text" wire:model="programName" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label small fw-medium">Stamps per Reward</label><input type="number" min="2" max="20" wire:model="stampsRequired" class="form-control" required></div>
                <div class="col-12"><label class="form-label small fw-medium">Reward Title</label><input type="text" wire:model="rewardTitle" class="form-control" required></div>
                <div class="col-12"><label class="form-label small fw-medium">Reward Description</label><textarea wire:model="rewardDescription" rows="2" class="form-control"></textarea></div>
                <div class="col-12"><div class="form-check"><input id="progActChk" type="checkbox" wire:model="programActive" class="form-check-input"><label for="progActChk" class="form-check-label small">Program Active</label></div></div>
                <div class="col-12"><button type="submit" class="btn btn-brand">Save Program Rules</button></div>
            </form>
        @endif
    </div>

    <!-- Show Member QR Modal -->
    @if($qrModalCode)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-sm modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 text-center">
                    <div class="modal-header">
                        <h2 class="modal-title h6">{{ $qrModalName }}</h2>
                        <button type="button" class="btn-close" wire:click="$set('qrModalCode', null)"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div id="modalMemberQrBox" class="d-inline-block bg-white p-2 rounded-3 border mb-2"></div>
                        <div class="font-monospace fw-bold small">{{ $qrModalCode }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

@assets
<script src="{{ asset('assets/js/lib/qrcode.min.js') }}"></script>
<script src="{{ asset('assets/js/lib/html5-qrcode.min.js') }}"></script>
@endassets

@script
<script>
    let html5Qr = null;
    let scanning = false;
    let lastCode = '';
    let lastTime = 0;

    const startBtn = document.getElementById('startCameraBtn');
    const stopBtn = document.getElementById('stopCameraBtn');
    const placeholder = document.getElementById('ownerQrPlaceholder');
    const fileInput = document.getElementById('scanQrFileInput');

    function onDecoded(decodedText) {
        const now = Date.now();
        if (decodedText === lastCode && now - lastTime < 3000) return;
        lastCode = decodedText;
        lastTime = now;
        $wire.handleQrDecoded(decodedText);
    }

    async function stopCamera() {
        if (!html5Qr || !scanning) return;
        try {
            await html5Qr.stop();
            html5Qr.clear();
        } catch (_) {}
        scanning = false;
        stopBtn?.classList.add('d-none');
        startBtn?.classList.remove('d-none');
        placeholder?.classList.remove('d-none');
    }

    startBtn?.addEventListener('click', async () => {
        if (scanning || typeof Html5Qrcode === 'undefined') return;
        try {
            html5Qr = new Html5Qrcode('ownerQrReader');
            placeholder?.classList.add('d-none');
            await html5Qr.start({ facingMode: 'environment' }, { fps: 10, qrbox: 200 }, onDecoded);
            scanning = true;
            startBtn.classList.add('d-none');
            stopBtn.classList.remove('d-none');
        } catch (err) {
            placeholder?.classList.remove('d-none');
            window.showMbbToast('Camera unavailable: ' + (err?.message || err), 'warning');
        }
    });

    stopBtn?.addEventListener('click', stopCamera);

    fileInput?.addEventListener('change', async (e) => {
        const file = e.target.files?.[0];
        if (!file || typeof Html5Qrcode === 'undefined') return;
        try {
            const tempQr = new Html5Qrcode('ownerQrReader');
            const decoded = await tempQr.scanFile(file, false);
            onDecoded(decoded);
        } catch (err) {
            window.showMbbToast('Could not detect a valid QR code in that image.', 'warning');
        }
        fileInput.value = '';
    });

    document.addEventListener('livewire:navigating', () => {
        stopCamera();
    }, { once: true });

    $wire.on('render-member-qr', (payload) => {
        const data = Array.isArray(payload) ? payload[0] : payload;
        setTimeout(() => {
            const box = document.getElementById('modalMemberQrBox');
            if (box && typeof window.qrcode === 'function') {
                box.innerHTML = '';
                const canvas = document.createElement('canvas');
                const qr = window.qrcode(0, 'M');
                qr.addData(String(data.payload || ''));
                qr.make();
                const count = qr.getModuleCount();
                const pad = 4;
                const cell = Math.max(2, Math.floor(196 / (count + pad * 2)));
                const size = cell * (count + pad * 2);
                canvas.width = size;
                canvas.height = size;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, size, size);
                ctx.fillStyle = '#1E140C';
                for (let r = 0; r < count; r++) {
                    for (let c = 0; c < count; c++) {
                        if (qr.isDark(r, c)) ctx.fillRect((c + pad) * cell, (r + pad) * cell, cell, cell);
                    }
                }
                box.appendChild(canvas);
            }
        }, 60);
    });
</script>
@endscript
