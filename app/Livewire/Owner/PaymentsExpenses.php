<?php

namespace App\Livewire\Owner;

use App\Models\Booking;
use App\Models\TransactionLedger;
use App\Services\FinanceService;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('layouts.owner', ['currentPage' => 'payments', 'ownerPageHeading' => 'Payments & Expenses'])]
class PaymentsExpenses extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $typeFilter = '';
    public string $categoryFilter = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public string $search = '';

    // Expense Modal
    public bool $showExpenseModal = false;
    public ?int $editingExpenseId = null;
    public string $expCategory = 'Ingredients';
    public string $expDescription = '';
    public string $expAmount = '';
    public string $expDate = '';
    public ?int $expBookingId = null;

    public function mount(): void
    {
        $this->dateFrom = Carbon::now()->startOfMonth()->toDateString();
        $this->dateTo = Carbon::now()->endOfMonth()->toDateString();
    }

    public function setPreset(string $preset): void
    {
        $now = Carbon::now(config('app.timezone', 'Asia/Manila'));
        if ($preset === 'month') {
            $this->dateFrom = $now->copy()->startOfMonth()->toDateString();
            $this->dateTo = $now->copy()->endOfMonth()->toDateString();
        } elseif ($preset === 'year') {
            $this->dateFrom = $now->copy()->startOfYear()->toDateString();
            $this->dateTo = $now->copy()->endOfYear()->toDateString();
        } else {
            $this->dateFrom = '';
            $this->dateTo = '';
        }
        $this->resetPage();
    }

    public function openExpenseModal(?int $id = null): void
    {
        $this->reset(['editingExpenseId', 'expDescription', 'expAmount', 'expBookingId']);
        $this->expCategory = 'Ingredients';
        $this->expDate = now()->toDateString();
        if ($id) {
            $txn = TransactionLedger::findOrFail($id);
            $this->editingExpenseId = $txn->id;
            $this->expCategory = $txn->category;
            $this->expDescription = $txn->description;
            $this->expAmount = (string) (float) $txn->amount;
            $this->expDate = $txn->transaction_date?->toDateString() ?? now()->toDateString();
            $this->expBookingId = $txn->booking_id;
        }
        $this->showExpenseModal = true;
    }

    public function saveExpense(FinanceService $financeService): void
    {
        $this->validate([
            'expCategory' => ['required', 'string', 'max:100'],
            'expDescription' => ['required', 'string', 'max:255'],
            'expAmount' => ['required', 'numeric', 'min:0.01'],
            'expDate' => ['required', 'date'],
        ]);

        try {
            $data = [
                'category' => $this->expCategory,
                'description' => $this->expDescription,
                'amount' => (float) $this->expAmount,
                'transaction_date' => $this->expDate,
                'booking_id' => $this->expBookingId ?: null,
            ];
            if ($this->editingExpenseId) {
                $financeService->updateExpense(TransactionLedger::findOrFail($this->editingExpenseId), $data);
                $msg = 'Expense entry updated.';
            } else {
                $financeService->createExpense($data, (int) auth()->id());
                $msg = 'Expense recorded in cashflow ledger.';
            }
            $this->showExpenseModal = false;
            $this->dispatch('toast', message: $msg, type: 'success');
        } catch (Throwable $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'danger');
        }
    }

    public function deleteExpense(int $id, FinanceService $financeService): void
    {
        try {
            $financeService->deleteExpense(TransactionLedger::findOrFail($id));
            $this->dispatch('toast', message: 'Expense deleted.', type: 'success');
        } catch (Throwable $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'danger');
        }
    }

    public function render(FinanceService $financeService)
    {
        $summary = $financeService->getCashflowSummary($this->dateFrom ?: null, $this->dateTo ?: null);
        $ledger = $financeService->buildLedgerQuery(
            $this->typeFilter ?: null,
            $this->categoryFilter ?: null,
            $this->dateFrom ?: null,
            $this->dateTo ?: null,
            $this->search ?: null
        )->paginate(15);

        $unpaidBookings = Booking::with('customer')
            ->whereIn('status', ['Awaiting Down Payment', 'Confirmed'])
            ->whereColumn('amount_paid_total', '<', 'total_price')
            ->orderBy('event_date')
            ->limit(10)
            ->get();

        $recentBookings = Booking::orderByDesc('event_date')->limit(30)->get(['id', 'reference_code', 'event_type']);

        return view('livewire.owner.payments-expenses', [
            'summary' => $summary,
            'ledger' => $ledger,
            'unpaidBookings' => $unpaidBookings,
            'recentBookings' => $recentBookings,
            'expenseCategories' => FinanceService::EXPENSE_CATEGORIES,
        ]);
    }
}
