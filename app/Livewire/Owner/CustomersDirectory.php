<?php

namespace App\Livewire\Owner;

use App\Models\Customer;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.owner', ['currentPage' => 'customers', 'ownerPageHeading' => 'Customers Directory'])]
class CustomersDirectory extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';
    public bool $repeatOnly = false;
    public ?int $selectedCustomerId = null;

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingRepeatOnly(): void { $this->resetPage(); }

    public function render()
    {
        $customers = Customer::with('loyaltyCard')
            ->withSum(['bookings as lifetime_spend' => fn ($q) => $q->whereNotIn('status', ['Cancelled', 'Rejected'])], 'amount_paid_total')
            ->when($this->repeatOnly, fn ($q) => $q->where('is_repeat_customer', true))
            ->when(trim($this->search) !== '', function ($q): void {
                $needle = '%' . strtolower(trim($this->search)) . '%';
                $q->where(function ($inner) use ($needle): void {
                    $inner->whereRaw('LOWER(full_name) LIKE ?', [$needle])
                        ->orWhere('phone_normalized', 'like', $needle)
                        ->orWhereRaw('LOWER(email) LIKE ?', [$needle]);
                });
            })
            ->orderByDesc('total_bookings_count')
            ->orderBy('full_name')
            ->paginate(6);

        $selectedCustomer = $this->selectedCustomerId
            ? Customer::with(['loyaltyCard', 'bookings' => fn ($q) => $q->latest('event_date')])->find($this->selectedCustomerId)
            : null;

        return view('livewire.owner.customers-directory', [
            'customers' => $customers,
            'selectedCustomer' => $selectedCustomer,
        ]);
    }
}
