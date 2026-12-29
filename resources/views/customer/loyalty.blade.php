@extends('layouts.customer')

@section('content')
@php
    $brand = \App\Models\SiteSetting::current();
    $brandName = $brand->business_name ?: config('app.name');
@endphp
<main id="main-content" class="py-4 py-md-5">
    <div class="container">
        <header class="text-center mb-4 mb-md-5">
            <span class="loyalty-eyebrow-pill mb-3">
                <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                <span>Scan-to-Stamp Digital Rewards</span>
            </span>
            <h1 class="display-5 mb-2" id="loyaltyHeroProgramName">{{ $program->program_name }}</h1>
            <p class="text-muted-brand mx-auto mb-0" style="max-width: 640px;">
                Collect <strong id="loyaltyHeroTarget">{{ $program->stamps_required }} stamps</strong> by presenting your personal QR code at your events or pickups to unlock:
                <strong class="text-chocolate" id="loyaltyHeroRewardTitle">{{ $program->reward_title }}</strong>.
            </p>
        </header>

        <!-- Lookup / Enrollment Card -->
        <section id="loyaltyAccessSection" class="row justify-content-center mb-4">
            <div class="col-lg-8 col-xl-7">
                <div class="card brand-card leaf-frame rounded-4 shadow-sm p-4 p-md-5">
                    <h2 class="h4 mb-1">Open or Activate Your Digital Card</h2>
                    <p class="small text-muted-brand mb-3">
                        Enter your mobile number (or existing card code) to view your stamps &amp; QR code. Past customers are recognized automatically.
                    </p>

                    <div id="loyaltyErrorBox" class="alert alert-danger rounded-3 small d-none"></div>

                    <form id="loyaltyLookupForm" class="d-flex flex-column gap-3" novalidate>
                        <div>
                            <label for="loyaltyIdentifierInput" class="form-label">Mobile Number or Card Code</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-phone" aria-hidden="true"></i></span>
                                <input type="text" id="loyaltyIdentifierInput" class="form-control"
                                       placeholder="e.g. 09171234567 or MBB-LOY-XXXXXXXX"
                                       value="{{ $initialCode ?: $initialPhone }}" autocomplete="tel" required>
                            </div>
                        </div>

                        <div id="loyaltyRegisterFields" class="card brand-card-warm rounded-4 p-3 d-none">
                            <div class="d-flex align-items-center gap-2 text-chocolate fw-semibold small mb-2">
                                <i class="bi bi-stars" aria-hidden="true"></i>
                                <span>New member! Complete your name to create your free loyalty card.</span>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label for="loyaltyFullNameInput" class="form-label small mb-1">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" id="loyaltyFullNameInput" class="form-control" maxlength="160" placeholder="e.g. Maria Santos">
                                </div>
                                <div class="col-md-6">
                                    <label for="loyaltyEmailInput" class="form-label small mb-1">Email (optional)</label>
                                    <input type="email" id="loyaltyEmailInput" class="form-control" maxlength="160" placeholder="maria@example.com">
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <button type="submit" class="btn btn-brand" id="loyaltyOpenBtn">
                                <i class="bi bi-qr-code" aria-hidden="true"></i>
                                <span id="loyaltyOpenBtnText">Open My Loyalty Card</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>

        <!-- Active Digital Loyalty Card Display -->
        <section id="loyaltyCardSection" class="row justify-content-center g-4 mb-5 d-none" aria-live="polite">
            <div class="col-lg-10 col-xl-9">
                <article class="loyalty-card-visual shadow-md" id="loyaltyCardVisual">
                    <div class="loyalty-card-header">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="loyalty-card-emblem" aria-hidden="true"><i class="bi bi-award-fill"></i></span>
                                <div>
                                    <div class="loyalty-card-brand">{{ $brandName }}</div>
                                    <div class="loyalty-card-program" id="cardProgramName">{{ $program->program_name }}</div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="loyalty-live-pill" title="Checks for new stamps automatically">
                                    <span class="loyalty-live-dot" aria-hidden="true"></span>
                                    <span>Live</span>
                                </span>
                                <button type="button" class="btn btn-sm btn-light rounded-pill px-3 fw-semibold" id="loyaltySwitchBtn">
                                    <i class="bi bi-arrow-left-right me-1" aria-hidden="true"></i>Switch Card
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="loyalty-card-body">
                        <div class="row g-4 align-items-center loyalty-pass-row">
                            <div class="col-lg-7 loyalty-pass-left">
                                <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-2">
                                    <div>
                                        <div class="small text-muted-brand">Card Holder</div>
                                        <h2 class="h3 mb-0" id="cardHolderName">—</h2>
                                        <div class="small text-muted-brand" id="cardPhoneDisplay"></div>
                                    </div>
                                    <div class="text-lg-end">
                                        <div class="small text-muted-brand">Current Progress</div>
                                        <div class="fs-4 fw-bold text-chocolate" id="cardStampFraction">0 / {{ $program->stamps_required }}</div>
                                    </div>
                                </div>

                                <div id="cardRewardReadyBanner" class="loyalty-reward-banner rounded-4 p-3 mb-3 d-none">
                                    <div class="d-flex align-items-start gap-2">
                                        <i class="bi bi-gift-fill fs-4 text-golden flex-shrink-0" aria-hidden="true"></i>
                                        <div>
                                            <div class="fw-bold text-chocolate"><span id="cardRewardCountText">1 Reward</span> Ready to Claim!</div>
                                            <div class="small text-dark" id="cardRewardBannerTitle">{{ $program->reward_title }}</div>
                                            <div class="small text-muted-brand mt-1">Show this QR code to our team at your next event or pickup to redeem.</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="loyalty-stamp-grid my-3" id="cardStampGrid" role="list" aria-label="Loyalty stamps"></div>

                                <div class="progress loyalty-progress mb-2" role="progressbar" aria-label="Stamp progress">
                                    <div class="progress-bar" id="cardProgressBar" style="width: 0%;"></div>
                                </div>
                                <p class="small text-muted-brand mb-3" id="cardProgressHint">—</p>

                                <div class="row g-2 text-center">
                                    <div class="col-4">
                                        <div class="p-2 rounded-3 bg-white border">
                                            <div class="small text-muted-brand">Total Stamps</div>
                                            <div class="fw-bold text-dark" id="cardLifetimeStamps">0</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="p-2 rounded-3 bg-white border">
                                            <div class="small text-muted-brand">Ready Rewards</div>
                                            <div class="fw-bold text-olive-dark" id="cardRewardsAvailable">0</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="p-2 rounded-3 bg-white border">
                                            <div class="small text-muted-brand">Redeemed</div>
                                            <div class="fw-bold text-chocolate" id="cardRewardsRedeemed">0</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-5 loyalty-pass-right">
                                <div class="loyalty-qr-panel text-center">
                                    <div class="small fw-semibold text-chocolate mb-2">Present to Scan &amp; Stamp</div>
                                    <div id="loyaltyQrContainer" class="d-inline-flex justify-content-center align-items-center bg-white p-3 rounded-4 border shadow-sm mb-2"></div>
                                    <div class="font-monospace fw-bold text-dark small mb-3" id="cardCodeText">—</div>
                                    <div class="d-grid gap-2">
                                        <button type="button" class="btn btn-brand btn-sm rounded-pill" id="saveCardPngBtn">
                                            <i class="bi bi-download me-1"></i>Save Card Pass (PNG)
                                        </button>
                                        <button type="button" class="btn btn-brand-outline btn-sm rounded-pill" id="copyCardCodeBtn">
                                            <i class="bi bi-clipboard me-1"></i>Copy Card Code
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </article>

                <!-- Recent Activity -->
                <div class="card brand-card rounded-4 shadow-sm p-4 mt-4">
                    <h3 class="h5 mb-3"><i class="bi bi-clock-history me-2"></i>Recent Stamp Activity</h3>
                    <div id="cardHistoryList" class="list-group list-group-flush small"></div>
                </div>
            </div>
        </section>

        <!-- How It Works -->
        <section class="row g-4 mt-2">
            <div class="col-md-4">
                <div class="card brand-card rounded-4 shadow-sm h-100 p-4 text-center">
                    <div class="state-panel-icon mx-auto mb-3"><i class="bi bi-phone"></i></div>
                    <h2 class="h5 mb-2">1. Open Your Digital Pass</h2>
                    <p class="small text-muted-brand mb-0">Enter your mobile number once to unlock your personal QR pass &mdash; no app download needed.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card brand-card rounded-4 shadow-sm h-100 p-4 text-center">
                    <div class="state-panel-icon mx-auto mb-3"><i class="bi bi-qr-code-scan"></i></div>
                    <h2 class="h5 mb-2">2. Scan at Every Event</h2>
                    <p class="small text-muted-brand mb-0">Present your QR code at setup or pickup. Stamps appear on your card automatically in real time.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card brand-card rounded-4 shadow-sm h-100 p-4 text-center">
                    <div class="state-panel-icon mx-auto mb-3"><i class="bi bi-gift"></i></div>
                    <h2 class="h5 mb-2">3. Unlock Sweet Perks</h2>
                    <p class="small text-muted-brand mb-0">Reach {{ $program->stamps_required }} stamps to claim {{ $program->reward_title }}!</p>
                </div>
            </div>
        </section>
    </div>
</main>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/lib/qrcode.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const publicCardUrl = @json(route('api.loyalty.card'));
    const enrollUrl = @json(route('api.loyalty.enroll'));
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const brandName = @json($brandName);

    let activeCard = null;
    let pollTimer = null;

    const identifierInput = document.getElementById('loyaltyIdentifierInput');
    const registerFields = document.getElementById('loyaltyRegisterFields');
    const fullNameInput = document.getElementById('loyaltyFullNameInput');
    const emailInput = document.getElementById('loyaltyEmailInput');
    const errorBox = document.getElementById('loyaltyErrorBox');

    function showErr(msg) {
        if (!msg) { errorBox.classList.add('d-none'); return; }
        errorBox.textContent = msg;
        errorBox.classList.remove('d-none');
    }

    function renderQrOnCanvas(canvas, text, size = 188) {
        if (!canvas || typeof window.qrcode !== 'function') return;
        const qr = window.qrcode(0, 'M');
        qr.addData(String(text || ''));
        qr.make();

        const moduleCount = qr.getModuleCount();
        const quietZone = 4;
        const totalModules = moduleCount + quietZone * 2;
        const cellSize = Math.max(2, Math.floor(size / totalModules));
        const actualSize = cellSize * totalModules;

        canvas.width = actualSize;
        canvas.height = actualSize;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, actualSize, actualSize);

        ctx.fillStyle = '#1E140C';
        for (let r = 0; r < moduleCount; r += 1) {
            for (let c = 0; c < moduleCount; c += 1) {
                if (qr.isDark(r, c)) {
                    ctx.fillRect((c + quietZone) * cellSize, (r + quietZone) * cellSize, cellSize, cellSize);
                }
            }
        }
    }

    function renderQr(payload) {
        const box = document.getElementById('loyaltyQrContainer');
        box.innerHTML = '';
        const canvas = document.createElement('canvas');
        canvas.setAttribute('aria-label', 'Loyalty QR Code');
        box.appendChild(canvas);
        renderQrOnCanvas(canvas, payload, 196);
    }

    function renderCard(card, program, isSilent = false) {
        const prevStamps = activeCard ? activeCard.lifetime_stamps : null;
        activeCard = card;

        document.getElementById('loyaltyAccessSection').classList.add('d-none');
        document.getElementById('loyaltyCardSection').classList.remove('d-none');
        document.getElementById('cardHolderName').textContent = card.customer_name;
        document.getElementById('cardPhoneDisplay').textContent = card.phone_raw;
        document.getElementById('cardStampFraction').textContent = `${card.stamps_count} / ${card.stamps_required}`;
        document.getElementById('cardLifetimeStamps').textContent = card.lifetime_stamps;
        document.getElementById('cardRewardsAvailable').textContent = card.rewards_available;
        document.getElementById('cardRewardsRedeemed').textContent = card.rewards_redeemed;
        document.getElementById('cardCodeText').textContent = card.card_code;

        const pct = Math.min(100, Math.round((card.stamps_count / Math.max(1, card.stamps_required)) * 100));
        document.getElementById('cardProgressBar').style.width = pct + '%';
        document.getElementById('cardProgressHint').textContent = card.stamps_remaining === 0
            ? 'Reward unlocked!'
            : `${card.stamps_remaining} more stamp(s) until your next reward!`;

        const rewardBanner = document.getElementById('cardRewardReadyBanner');
        rewardBanner.classList.toggle('d-none', card.rewards_available <= 0);
        if (card.rewards_available > 0) {
            document.getElementById('cardRewardCountText').textContent = `${card.rewards_available} Reward${card.rewards_available > 1 ? 's' : ''}`;
        }

        const grid = document.getElementById('cardStampGrid');
        grid.innerHTML = '';
        for (let i = 1; i <= card.stamps_required; i++) {
            const filled = i <= card.stamps_count;
            const isFinal = i === card.stamps_required;
            const slot = document.createElement('div');
            slot.className = ['loyalty-stamp-slot', filled ? 'is-stamped' : '', isFinal ? 'is-final' : ''].filter(Boolean).join(' ');
            slot.setAttribute('role', 'listitem');
            slot.setAttribute('aria-label', `Stamp ${i} of ${card.stamps_required}: ${filled ? 'Earned' : 'Empty'}`);
            slot.innerHTML = filled
                ? '<i class="bi bi-patch-check-fill" aria-hidden="true"></i>'
                : (isFinal
                    ? '<i class="bi bi-gift" aria-hidden="true"></i>'
                    : `<span>${i}</span>`);
            grid.appendChild(slot);
        }

        if (!isSilent) {
            renderQr(card.qr_payload);
            try { localStorage.setItem('mbb_loyalty_code', card.card_code); } catch (_) {}
        }

        const hist = document.getElementById('cardHistoryList');
        if (!card.events || !card.events.length) {
            hist.innerHTML = '<div class="text-muted-brand py-2">No stamps recorded yet. Present your QR pass at your next event!</div>';
        } else {
            hist.innerHTML = card.events.map(ev => `
                <div class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <div class="fw-semibold">${ev.event_type}${ev.booking_ref ? ' · ' + ev.booking_ref : ''}</div>
                        <div class="text-muted-brand">${ev.notes || ''}</div>
                    </div>
                    <div class="text-end">
                        <span class="badge ${ev.stamps_delta > 0 ? 'text-bg-success' : (ev.rewards_delta < 0 ? 'text-bg-primary' : 'text-bg-secondary')}">
                            ${ev.stamps_delta !== 0 ? (ev.stamps_delta > 0 ? '+' : '') + ev.stamps_delta + ' stamp' : (ev.rewards_delta < 0 ? 'Reward Redeemed' : 'Update')}
                        </span>
                        <div class="text-muted-brand" style="font-size:11px;">${ev.created_at || ''}</div>
                    </div>
                </div>
            `).join('');
        }

        if (isSilent && prevStamps !== null && card.lifetime_stamps > prevStamps) {
            window.showMbbToast(`+${card.lifetime_stamps - prevStamps} new stamp added to your card!`, 'success');
        }

        startPolling();
    }

    function startPolling() {
        if (pollTimer) clearInterval(pollTimer);
        pollTimer = setInterval(async () => {
            if (!activeCard || document.hidden) return;
            try {
                const r = await fetch(`${publicCardUrl}?code=${encodeURIComponent(activeCard.card_code)}`);
                const j = await r.json();
                if (j?.data?.found && j.data.card) {
                    renderCard(j.data.card, j.data.program, true);
                }
            } catch (_) {}
        }, 6000);
    }

    async function lookupOrEnroll(identifier, fullName = '', email = '') {
        showErr('');
        const isCode = /^MBB-LOY-/i.test(identifier);
        if (isCode) {
            const r = await fetch(`${publicCardUrl}?code=${encodeURIComponent(identifier)}`);
            const j = await r.json();
            if (!r.ok || !j.success) throw new Error(j.error || 'Lookup failed.');
            if (!j.data.found) throw new Error('No loyalty card found for that card code.');
            renderCard(j.data.card, j.data.program);
            return;
        }

        const r = await fetch(enrollUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ phone: identifier, full_name: fullName || null, email: email || null }),
        });
        const j = await r.json();
        if (!r.ok || !j.success) throw new Error(j.error || j.message || 'Unable to open loyalty card.');

        if (j.data.needs_registration) {
            registerFields.classList.remove('d-none');
            document.getElementById('loyaltyOpenBtnText').textContent = 'Activate Free Loyalty Card';
            fullNameInput.focus();
            return;
        }

        registerFields.classList.add('d-none');
        renderCard(j.data.card, j.data.program);
        if (j.data.is_new_card) {
            window.showMbbToast('Welcome to the Bliss Club! Your digital loyalty card is ready.', 'success');
        }
    }

    document.getElementById('loyaltyLookupForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const val = identifierInput.value.trim();
        if (!val) return showErr('Please enter your mobile number or card code.');
        try {
            await lookupOrEnroll(val, fullNameInput.value.trim(), emailInput.value.trim());
        } catch (err) {
            showErr(err.message);
        }
    });

    document.getElementById('loyaltySwitchBtn').addEventListener('click', () => {
        if (pollTimer) clearInterval(pollTimer);
        activeCard = null;
        document.getElementById('loyaltyCardSection').classList.add('d-none');
        document.getElementById('loyaltyAccessSection').classList.remove('d-none');
        registerFields.classList.add('d-none');
        document.getElementById('loyaltyOpenBtnText').textContent = 'Open My Loyalty Card';
        identifierInput.value = '';
        identifierInput.focus();
    });

    document.getElementById('copyCardCodeBtn').addEventListener('click', async () => {
        if (!activeCard) return;
        await navigator.clipboard.writeText(activeCard.card_code);
        window.showMbbToast('Card code copied: ' + activeCard.card_code);
    });

    document.getElementById('saveCardPngBtn').addEventListener('click', () => {
        if (!activeCard) return;
        const qrCanvas = document.querySelector('#loyaltyQrContainer canvas');
        const canvas = document.createElement('canvas');
        canvas.width = 720;
        canvas.height = 420;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#F8F3EA';
        ctx.fillRect(0, 0, 720, 420);
        ctx.fillStyle = '#5A5E34';
        ctx.fillRect(0, 0, 720, 96);
        ctx.fillStyle = '#FFFDF9';
        ctx.font = 'bold 28px Georgia, serif';
        ctx.fillText(brandName, 36, 52);
        ctx.font = '16px sans-serif';
        ctx.fillText('Digital Loyalty Stamp Pass', 36, 78);
        ctx.fillStyle = '#382719';
        ctx.font = 'bold 26px Georgia, serif';
        ctx.fillText(activeCard.customer_name, 36, 155);
        ctx.font = '18px sans-serif';
        ctx.fillStyle = '#6E5A49';
        ctx.fillText(`Stamps: ${activeCard.stamps_count} / ${activeCard.stamps_required}`, 36, 195);
        ctx.fillText(`Ready Rewards: ${activeCard.rewards_available}`, 36, 225);
        ctx.font = 'bold 20px monospace';
        ctx.fillStyle = '#382719';
        ctx.fillText(activeCard.card_code, 36, 365);
        if (qrCanvas) {
            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(468, 128, 212, 212);
            ctx.drawImage(qrCanvas, 486, 146, 176, 176);
        }
        const a = document.createElement('a');
        a.download = `${activeCard.card_code}.png`;
        a.href = canvas.toDataURL('image/png');
        a.click();
    });

    const initial = identifierInput.value.trim() || (() => { try { return localStorage.getItem('mbb_loyalty_code') || ''; } catch (_) { return ''; } })();
    if (initial) {
        identifierInput.value = initial;
        lookupOrEnroll(initial).catch(() => {});
    }
});
</script>
@endpush
