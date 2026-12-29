<?php

namespace App\Livewire\Owner;

use App\Models\Booking;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgramSetting;
use App\Models\LoyaltyStampEvent;
use App\Services\LoyaltyService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('layouts.owner', ['currentPage' => 'loyalty', 'ownerPageHeading' => 'Loyalty Scanner & Rewards'])]
class LoyaltyScanner extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Url(as: 'code')]
    public string $initialCode = '';

    public string $activeTab = 'members';
    public string $lookupInput = '';
    public bool $quickAutoStamp = false;

    // Active loaded card
    public ?int $activeCardId = null;
    public int $stampAmount = 1;
    public ?int $selectedBookingId = null;
    public string $stampNotes = '';
    public string $redeemNotes = '';
    public int $adjustDelta = -1;
    public string $adjustNotes = '';

    // Directory search
    public string $memberSearch = '';
    public bool $onlyWithRewards = false;

    // Show QR modal
    public ?string $qrModalCode = null;
    public string $qrModalName = '';

    // Program Rules form
    public string $programName = '';
    public int $stampsRequired = 5;
    public string $rewardTitle = '';
    public string $rewardDescription = '';
    public bool $programActive = true;

    public function mount(LoyaltyService $loyaltyService): void
    {
        $prog = LoyaltyProgramSetting::current();
        $this->programName = $prog->program_name;
        $this->stampsRequired = (int) $prog->stamps_required;
        $this->rewardTitle = $prog->reward_title;
        $this->rewardDescription = (string) ($prog->reward_description ?? '');
        $this->programActive = (bool) $prog->is_active;

        if ($this->initialCode !== '') {
            $this->lookupInput = $this->initialCode;
            $this->lookupCard($loyaltyService, false);
        }
    }

    public function updatingMemberSearch(): void { $this->resetPage(); }
    public function updatingOnlyWithRewards(): void { $this->resetPage(); }

    public function handleQrDecoded(string $rawPayload, LoyaltyService $loyaltyService): void
    {
        $this->lookupInput = trim($rawPayload);
        $this->lookupCard($loyaltyService, $this->quickAutoStamp);
    }

    public function lookupCard(LoyaltyService $loyaltyService, bool $autoStamp = false): void
    {
        $input = trim($this->lookupInput);
        if ($input === '') {
            $this->dispatch('toast', message: 'Enter a card code, mobile number, email, or name.', type: 'warning');

            return;
        }

        $customer = $loyaltyService->adminLookupCustomer($input);
        if (! $customer) {
            $this->dispatch('toast', message: 'No matching loyalty card or customer found.', type: 'danger');

            return;
        }

        $issued = $loyaltyService->issueCardForCustomer($customer);
        /** @var LoyaltyCard $card */
        $card = $issued['card'];

        $this->activeCardId = $card->id;
        $this->selectedBookingId = null;
        $this->stampAmount = 1;
        $this->stampNotes = '';

        if ($autoStamp) {
            $this->stampActiveCard($loyaltyService);
        } else {
            $this->dispatch('toast', message: "Loaded card for {$card->customer?->full_name}.", type: 'success');
        }
    }

    public function loadMemberByCode(string $code, LoyaltyService $loyaltyService): void
    {
        $this->lookupInput = $code;
        $this->lookupCard($loyaltyService, false);
    }

    public function stampActiveCard(LoyaltyService $loyaltyService): void
    {
        if (! $this->activeCardId) {
            return;
        }
        $card = LoyaltyCard::with('customer')->find($this->activeCardId);
        if (! $card) {
            return;
        }

        try {
            $result = $loyaltyService->stampCard(
                $card->card_code,
                max(1, min(10, $this->stampAmount)),
                $this->selectedBookingId ?: null,
                trim($this->stampNotes) ?: null,
                (int) auth()->id()
            );

            $this->stampNotes = '';
            $this->selectedBookingId = null;
            $msg = $result['rewards_unlocked'] > 0
                ? "+{$this->stampAmount} stamp(s) added — {$result['rewards_unlocked']} NEW REWARD UNLOCKED!"
                : "+{$this->stampAmount} stamp(s) added to {$card->customer?->full_name}'s card.";
            $this->dispatch('toast', message: $msg, type: 'success');
        } catch (Throwable $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'danger');
        }
    }

    public function redeemActiveReward(LoyaltyService $loyaltyService): void
    {
        if (! $this->activeCardId) {
            return;
        }
        $card = LoyaltyCard::with('customer')->find($this->activeCardId);
        if (! $card) {
            return;
        }

        try {
            $loyaltyService->redeemReward($card->card_code, 1, $this->selectedBookingId ?: null, trim($this->redeemNotes) ?: null, (int) auth()->id());
            $this->redeemNotes = '';
            $this->dispatch('toast', message: "Reward redeemed for {$card->customer?->full_name}!", type: 'success');
        } catch (Throwable $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'danger');
        }
    }

    public function adjustActiveStamps(LoyaltyService $loyaltyService): void
    {
        if (! $this->activeCardId) {
            return;
        }
        $card = LoyaltyCard::with('customer')->find($this->activeCardId);
        if (! $card) {
            return;
        }

        try {
            $loyaltyService->adjustStamps($card->card_code, $this->adjustDelta, trim($this->adjustNotes) ?: 'Owner adjustment', (int) auth()->id());
            $this->adjustNotes = '';
            $this->dispatch('toast', message: 'Stamp balance adjusted.', type: 'success');
        } catch (Throwable $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'danger');
        }
    }

    public function showMemberQr(string $code, string $name): void
    {
        $this->qrModalCode = $code;
        $this->qrModalName = $name;
        $this->dispatch('render-member-qr', payload: 'MARDIS-LOYALTY:' . $code);
    }

    public function saveProgramRules(): void
    {
        $this->validate([
            'programName' => ['required', 'string', 'max:150'],
            'stampsRequired' => ['required', 'integer', 'min:2', 'max:20'],
            'rewardTitle' => ['required', 'string', 'max:200'],
            'rewardDescription' => ['nullable', 'string', 'max:1000'],
        ]);

        $prog = LoyaltyProgramSetting::current();
        $prog->update([
            'program_name' => trim($this->programName),
            'stamps_required' => $this->stampsRequired,
            'reward_title' => trim($this->rewardTitle),
            'reward_description' => trim($this->rewardDescription) ?: null,
            'is_active' => $this->programActive,
            'updated_by_user_id' => auth()->id(),
        ]);

        $this->dispatch('toast', message: 'Loyalty program rules updated.', type: 'success');
    }

    public function render(LoyaltyService $loyaltyService)
    {
        $program = LoyaltyProgramSetting::current();
        $kpis = $loyaltyService->getSummaryKpis();

        $activeCard = $this->activeCardId
            ? LoyaltyCard::with(['customer', 'events' => fn ($q) => $q->with('booking')->latest('created_at')->limit(10)])->find($this->activeCardId)
            : null;

        $eligibleBookings = $activeCard
            ? Booking::where('customer_id', $activeCard->customer_id)
                ->whereNotIn('status', ['Cancelled', 'Rejected'])
                ->latest('event_date')
                ->limit(10)
                ->get()
            : collect();

        $members = LoyaltyCard::with('customer')
            ->when($this->onlyWithRewards, fn ($q) => $q->where('rewards_available', '>', 0))
            ->when(trim($this->memberSearch) !== '', function ($q): void {
                $needle = '%' . strtolower(trim($this->memberSearch)) . '%';
                $q->where(function ($inner) use ($needle): void {
                    $inner->whereRaw('LOWER(card_code) LIKE ?', [$needle])
                        ->orWhereHas('customer', fn ($c) => $c->whereRaw('LOWER(full_name) LIKE ?', [$needle])
                            ->orWhere('phone_normalized', 'like', $needle));
                });
            })
            ->orderByDesc('last_stamped_at')
            ->orderByDesc('id')
            ->paginate(10);

        $auditLog = LoyaltyStampEvent::with(['card.customer', 'booking', 'user'])
            ->latest('created_at')
            ->limit(25)
            ->get();

        return view('livewire.owner.loyalty-scanner', [
            'program' => $program,
            'kpis' => $kpis,
            'activeCard' => $activeCard,
            'eligibleBookings' => $eligibleBookings,
            'members' => $members,
            'auditLog' => $auditLog,
        ]);
    }
}
