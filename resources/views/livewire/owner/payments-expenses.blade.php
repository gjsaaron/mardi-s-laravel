<div>
    <!-- Summary KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card brand-card rounded-4 shadow-sm p-4">
                <div class="small text-muted-brand">Money In (Payments)</div>
                <div class="fs-3 fw-bold text-success">₱{{ number_format($summary['money_in'], 2) }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card brand-card rounded-4 shadow-sm p-4">
                <div class="small text-muted-brand">Money Out (Expenses &amp; Refunds)</div>
                <div class="fs-3 fw-bold text-danger">₱{{ number_format($summary['money_out'], 2) }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card brand-card rounded-4 shadow-sm p-4">
                <div class="small text-muted-brand">Net Cashflow</div>
                <div class="fs-3 fw-bold {{ $summary['net_profit'] >= 0 ? 'text-primary-brand' : 'text-danger' }}">₱{{ number_format($summary['net_profit'], 2) }}</div>
            </div>
        </div>
    </div>

    <!-- Unpaid Booking Balances -->
    @if($unpaidBookings->isNotEmpty())
        <div class="card brand-card rounded-4 shadow-sm p-4 mb-4">
            <h2 class="h5 mb-3">Upcoming Unpaid Booking Balances</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle small mb-0">
                    <thead class="table-light"><tr><th>Ref</th><th>Client</th><th>Event Date</th><th class="text-end">Total</th><th class="text-end">Balance Due</th><th></th></tr></thead>
                    <tbody>
                        @foreach($unpaidBookings as $ub)
                            <tr>
                                <td class="font-monospace fw-semibold">{{ $ub->reference_code }}</td>
                                <td>{{ $ub->customer?->full_name }}</td>
                                <td>{{ $ub->event_date?->format('M j, Y') }}</td>
                                <td class="text-end">₱{{ number_format((float) $ub->total_price, 2) }}</td>
                                <td class="text-end fw-bold text-danger">₱{{ number_format((float) $ub->balance_due, 2) }}</td>
                                <td class="text-end"><a href="{{ route('owner.bookings.show', $ub->id) }}" wire:navigate class="btn btn-brand-outline btn-sm">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Ledger Controls -->
    <div class="card brand-card rounded-4 shadow-sm p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="btn-group btn-group-sm">
                <button type="button" wire:click="setPreset('month')" class="btn btn-brand-outline">This Month</button>
                <button type="button" wire:click="setPreset('year')" class="btn btn-brand-outline">This Year</button>
                <button type="button" wire:click="setPreset('all')" class="btn btn-brand-outline">All Time</button>
            </div>
            <button type="button" wire:click="openExpenseModal" class="btn btn-brand btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Record Expense
            </button>
        </div>
        <div class="row g-2">
            <div class="col-md-4"><input type="search" wire:model.live.debounce.300ms="search" class="form-control form-control-sm" placeholder="Search description, category, ref..."></div>
            <div class="col-md-2">
                <select wire:model.live="typeFilter" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    <option value="Money_In">Money In</option>
                    <option value="Money_Out">Money Out</option>
                </select>
            </div>
            <div class="col-md-3"><input type="date" wire:model.live="dateFrom" class="form-control form-control-sm"></div>
            <div class="col-md-3"><input type="date" wire:model.live="dateTo" class="form-control form-control-sm"></div>
        </div>
    </div>

    <!-- Ledger Table -->
    <div class="card brand-card rounded-4 shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle small mb-0">
                <thead class="table-light"><tr><th>Date</th><th>Type</th><th>Category &amp; Description</th><th class="text-end">Amount</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse($ledger as $txn)
                        <tr>
                            <td class="text-nowrap">{{ $txn->transaction_date?->format('M j, Y') }}</td>
                            <td>
                                <span class="badge {{ $txn->transaction_type === 'Money_In' ? 'text-bg-success' : 'text-bg-danger' }}">
                                    {{ str_replace('_', ' ', $txn->transaction_type) }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $txn->category }}</div>
                                <div class="text-muted-brand">{{ $txn->description }}</div>
                            </td>
                            <td class="text-end fw-bold {{ $txn->transaction_type === 'Money_In' ? 'text-success' : 'text-danger' }}">
                                {{ $txn->transaction_type === 'Money_In' ? '+' : '-' }}₱{{ number_format((float) $txn->amount, 2) }}
                            </td>
                            <td class="text-end text-nowrap">
                                @if($txn->transaction_type === 'Money_Out')
                                    <button type="button" wire:click="openExpenseModal({{ $txn->id }})" class="btn btn-brand-outline btn-sm">Edit</button>
                                    <button type="button" wire:click="deleteExpense({{ $txn->id }})" wire:confirm="Delete this expense entry?" class="btn btn-outline-danger btn-sm">&times;</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted-brand py-5">No transactions in this date range.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($ledger->hasPages())
            <div class="p-3 border-top">{{ $ledger->links() }}</div>
        @endif
    </div>

    <!-- Expense Modal -->
    @if($showExpenseModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.45);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0">
                    <div class="modal-header">
                        <h2 class="modal-title h5">{{ $editingExpenseId ? 'Edit Expense' : 'Record Expense' }}</h2>
                        <button type="button" class="btn-close" wire:click="$set('showExpenseModal', false)"></button>
                    </div>
                    <form wire:submit="saveExpense">
                        <div class="modal-body row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-medium">Category *</label>
                                <select wire:model="expCategory" class="form-select">
                                    @foreach($expenseCategories as $cat)
                                        <option value="{{ $cat }}">{{ $cat }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-medium">Date *</label>
                                <input type="date" wire:model="expDate" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-medium">Description *</label>
                                <input type="text" wire:model="expDescription" class="form-control" placeholder="e.g., S&R Brie & grapes restock" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-medium">Amount (₱) *</label>
                                <input type="number" step="0.01" min="0.01" wire:model="expAmount" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-medium">Link to Booking (optional)</label>
                                <select wire:model="expBookingId" class="form-select">
                                    <option value="">General Operating Expense</option>
                                    @foreach($recentBookings as $rb)
                                        <option value="{{ $rb->id }}">{{ $rb->reference_code }} ({{ $rb->event_type }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-brand-outline" wire:click="$set('showExpenseModal', false)">Cancel</button>
                            <button type="submit" class="btn btn-brand">Save Expense</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
