<?php

namespace App\Livewire\Owner;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.owner', ['currentPage' => 'settings', 'ownerPageHeading' => 'Settings & Owner Account'])]
class SettingsManager extends Component
{
    use WithFileUploads;

    // Business Profile & Rules
    public string $businessName = '';
    public string $tagline = '';
    public string $contactMobile = '';
    public string $contactEmail = '';
    public string $businessAddress = '';
    public int $defaultDailyCapacity = 3;
    public int $prepLeadDays = 3;
    public int $downPaymentPercent = 50;

    // Payment Channels (stored as JSON array in SiteSetting::payment_channels)
    public string $gcashAccountName = '';
    public string $gcashNumber = '';
    public string $gcashQrPath = '';
    public string $mayaAccountName = '';
    public string $mayaNumber = '';
    public string $mayaQrPath = '';
    public string $bankName = 'Bank Transfer (BPI)';
    public string $bankAccountName = '';
    public string $bankAccountNumber = '';
    public string $bankQrPath = '';
    public $gcashQrUpload = null;
    public $mayaQrUpload = null;
    public $bankQrUpload = null;

    // Single-Owner Password Change
    public string $currentPassword = '';
    public string $newPassword = '';
    public string $newPasswordConfirmation = '';

    public function mount(): void
    {
        $s = SiteSetting::current(true);
        $this->businessName = $s->business_name;
        $this->tagline = (string) ($s->tagline ?? '');
        $this->contactMobile = (string) ($s->contact_mobile ?? '');
        $this->contactEmail = (string) ($s->contact_email ?? '');
        $this->businessAddress = (string) ($s->business_address ?? '');
        $this->defaultDailyCapacity = (int) $s->default_daily_capacity;
        $this->prepLeadDays = (int) $s->prep_lead_days;
        $this->downPaymentPercent = $s->downPaymentPercent();

        $channels = is_array($s->payment_channels) ? $s->payment_channels : [];
        foreach ($channels as $ch) {
            $method = strtolower((string) ($ch['method'] ?? ''));
            if (str_contains($method, 'gcash')) {
                $this->gcashAccountName = (string) ($ch['account_name'] ?? '');
                $this->gcashNumber = (string) ($ch['account_number'] ?? '');
                $this->gcashQrPath = (string) ($ch['qr_image'] ?? '');
            } elseif (str_contains($method, 'maya')) {
                $this->mayaAccountName = (string) ($ch['account_name'] ?? '');
                $this->mayaNumber = (string) ($ch['account_number'] ?? '');
                $this->mayaQrPath = (string) ($ch['qr_image'] ?? '');
            } else {
                $this->bankName = (string) ($ch['method'] ?? 'Bank Transfer');
                $this->bankAccountName = (string) ($ch['account_name'] ?? '');
                $this->bankAccountNumber = (string) ($ch['account_number'] ?? '');
                $this->bankQrPath = (string) ($ch['qr_image'] ?? '');
            }
        }
    }

    public function saveBusinessSettings(): void
    {
        $this->validate([
            'businessName' => ['required', 'string', 'max:150'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'contactMobile' => ['nullable', 'string', 'max:40'],
            'contactEmail' => ['nullable', 'email', 'max:150'],
            'businessAddress' => ['nullable', 'string', 'max:255'],
            'defaultDailyCapacity' => ['required', 'integer', 'min:1', 'max:20'],
            'prepLeadDays' => ['required', 'integer', 'min:0', 'max:30'],
            'downPaymentPercent' => ['required', 'integer', 'min:10', 'max:100'],
        ]);

        $s = SiteSetting::current(true);
        $s->fill([
            'id' => 1,
            'business_name' => trim($this->businessName),
            'tagline' => trim($this->tagline) ?: null,
            'contact_mobile' => trim($this->contactMobile) ?: null,
            'contact_email' => trim($this->contactEmail) ?: null,
            'business_address' => trim($this->businessAddress) ?: null,
            'default_daily_capacity' => $this->defaultDailyCapacity,
            'prep_lead_days' => $this->prepLeadDays,
            'down_payment_rate' => round($this->downPaymentPercent / 100, 2),
            'updated_by_user_id' => auth()->id(),
        ])->save();
        SiteSetting::clearCache();

        $this->dispatch('toast', message: 'Business profile & booking rules saved!', type: 'success');
    }

    public function savePaymentChannels(): void
    {
        $this->validate([
            'gcashQrUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'mayaQrUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'bankQrUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($this->gcashQrUpload) {
            $this->gcashQrPath = $this->gcashQrUpload->store('payment-qr', 'public');
            $this->gcashQrUpload = null;
        }
        if ($this->mayaQrUpload) {
            $this->mayaQrPath = $this->mayaQrUpload->store('payment-qr', 'public');
            $this->mayaQrUpload = null;
        }
        if ($this->bankQrUpload) {
            $this->bankQrPath = $this->bankQrUpload->store('payment-qr', 'public');
            $this->bankQrUpload = null;
        }

        $s = SiteSetting::current(true);
        $s->fill([
            'id' => 1,
            'payment_number' => trim($this->gcashNumber) ?: $s->payment_number,
            'payment_channels' => [
                ['method' => 'GCash', 'account_name' => trim($this->gcashAccountName), 'account_number' => trim($this->gcashNumber), 'qr_image' => $this->gcashQrPath],
                ['method' => 'Maya', 'account_name' => trim($this->mayaAccountName), 'account_number' => trim($this->mayaNumber), 'qr_image' => $this->mayaQrPath],
                ['method' => trim($this->bankName) ?: 'Bank Transfer', 'account_name' => trim($this->bankAccountName), 'account_number' => trim($this->bankAccountNumber), 'qr_image' => $this->bankQrPath],
            ],
            'updated_by_user_id' => auth()->id(),
        ])->save();
        SiteSetting::clearCache();

        $this->dispatch('toast', message: 'Payment channels & QR codes saved!', type: 'success');
    }

    public function changePassword(): void
    {
        $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', 'min:8'],
            'newPasswordConfirmation' => ['required', 'same:newPassword'],
        ]);

        /** @var User $user */
        $user = auth()->user();
        if (! Hash::check($this->currentPassword, $user->password)) {
            $this->addError('currentPassword', 'Your current password is incorrect.');

            return;
        }

        $user->forceFill(['password' => Hash::make($this->newPassword)])->save();
        $this->reset(['currentPassword', 'newPassword', 'newPasswordConfirmation']);
        $this->dispatch('toast', message: 'Owner password updated securely.', type: 'success');
    }

    public function render()
    {
        $dbDriver = DB::connection()->getDriverName();
        $dbOk = true;
        try {
            DB::select('SELECT 1');
        } catch (\Throwable) {
            $dbOk = false;
        }

        return view('livewire.owner.settings-manager', [
            'settings' => SiteSetting::current(),
            'dbDriver' => $dbDriver,
            'dbOk' => $dbOk,
        ]);
    }
}
