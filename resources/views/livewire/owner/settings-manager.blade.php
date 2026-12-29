<div class="row g-4">
    <!-- Left Column: Business Profile & Payment Channels -->
    <div class="col-lg-7">
        <div class="card brand-card rounded-4 shadow-sm p-4 mb-4">
            <h2 class="h5 mb-3">Business Profile &amp; Booking Rules</h2>
            <form wire:submit="saveBusinessSettings" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-medium">Business Name *</label>
                    <input type="text" wire:model="businessName" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-medium">Tagline</label>
                    <input type="text" wire:model="tagline" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-medium">Contact Mobile</label>
                    <input type="text" wire:model="contactMobile" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-medium">Contact Email</label>
                    <input type="email" wire:model="contactEmail" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-medium">Business Address</label>
                    <input type="text" wire:model="businessAddress" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-medium">Max Events / Day</label>
                    <input type="number" min="1" max="20" wire:model="defaultDailyCapacity" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-medium">Prep Lead Days</label>
                    <input type="number" min="0" max="30" wire:model="prepLeadDays" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-medium">Down Payment (%)</label>
                    <input type="number" min="10" max="100" wire:model="downPaymentPercent" class="form-control" required>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-brand">Save Business Rules</button>
                </div>
            </form>
        </div>

        <div class="card brand-card rounded-4 shadow-sm p-4">
            <h2 class="h5 mb-3">Official Payment Channels &amp; QR Codes</h2>
            <form wire:submit="savePaymentChannels" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-medium">GCash Account Name</label>
                    <input type="text" wire:model="gcashAccountName" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-medium">GCash Number</label>
                    <input type="text" wire:model="gcashNumber" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-medium">Upload GCash QR (optional)</label>
                    <input type="file" wire:model="gcashQrUpload" accept="image/*" class="form-control form-control-sm">
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-medium">Maya Account Name</label>
                    <input type="text" wire:model="mayaAccountName" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-medium">Maya Number</label>
                    <input type="text" wire:model="mayaNumber" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-medium">Upload Maya QR (optional)</label>
                    <input type="file" wire:model="mayaQrUpload" accept="image/*" class="form-control form-control-sm">
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-medium">Bank Name</label>
                    <input type="text" wire:model="bankName" class="form-control" placeholder="BPI / BDO">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-medium">Account Name</label>
                    <input type="text" wire:model="bankAccountName" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-medium">Account Number</label>
                    <input type="text" wire:model="bankAccountNumber" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-medium">Upload Bank QR (optional)</label>
                    <input type="file" wire:model="bankQrUpload" accept="image/*" class="form-control form-control-sm">
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-brand">Save Payment Channels</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Column: Single-Owner Security & System Health -->
    <div class="col-lg-5">
        <div class="card brand-card rounded-4 shadow-sm p-4 mb-4">
            <h2 class="h5 mb-1">Owner Account Security</h2>
            <p class="small text-muted-brand mb-3">Signed in as <strong>{{ auth()->user()?->email }}</strong> (Single-Owner Account)</p>

            <form wire:submit="changePassword" class="d-flex flex-column gap-3">
                <div>
                    <label class="form-label small fw-medium">Current Password</label>
                    <input type="password" wire:model="currentPassword" class="form-control" required>
                    @error('currentPassword')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label small fw-medium">New Password (min 8 chars)</label>
                    <input type="password" wire:model="newPassword" class="form-control" required minlength="8">
                    @error('newPassword')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label small fw-medium">Confirm New Password</label>
                    <input type="password" wire:model="newPasswordConfirmation" class="form-control" required minlength="8">
                    @error('newPasswordConfirmation')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <button type="submit" class="btn btn-brand">Update Owner Password</button>
            </form>
        </div>

        <div class="card brand-card rounded-4 shadow-sm p-4">
            <h2 class="h5 mb-3">Platform Health</h2>
            <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                <li class="d-flex justify-content-between">
                    <span class="text-muted-brand">Database Connection</span>
                    <span class="badge {{ $dbOk ? 'text-bg-success' : 'text-bg-danger' }}">{{ $dbOk ? strtoupper($dbDriver) . ' Connected' : 'Offline' }}</span>
                </li>
                <li class="d-flex justify-content-between">
                    <span class="text-muted-brand">Framework</span>
                    <strong>Laravel {{ app()->version() }}</strong>
                </li>
                <li class="d-flex justify-content-between">
                    <span class="text-muted-brand">Timezone</span>
                    <strong>{{ config('app.timezone') }}</strong>
                </li>
                <li class="d-flex justify-content-between">
                    <span class="text-muted-brand">Daily Scheduler Command</span>
                    <code>php artisan mardis:daily-check</code>
                </li>
            </ul>
        </div>
    </div>
</div>
