<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\TransactionLedger;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class FinanceService
{
    public const EXPENSE_CATEGORIES = [
        'Ingredients',
        'Packaging & Styling',
        'Logistics & Fuel',
        'Staffing & Crew',
        'Equipment & Props',
        'Marketing & Ads',
        'Utilities & Rent',
        'Customer Refund',
        'Miscellaneous',
    ];

    /**
     * @return array{money_in:float, money_out:float, net_profit:float, txn_count:int}
     */
    public function getCashflowSummary(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $query = TransactionLedger::query();
        if ($dateFrom) {
            $query->whereDate('transaction_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('transaction_date', '<=', $dateTo);
        }

        $moneyIn = (float) (clone $query)->where('transaction_type', 'Money_In')->sum('amount');
        $moneyOut = (float) (clone $query)->where('transaction_type', 'Money_Out')->sum('amount');
        $count = (clone $query)->count();

        return [
            'money_in' => round($moneyIn, 2),
            'money_out' => round($moneyOut, 2),
            'net_profit' => round($moneyIn - $moneyOut, 2),
            'txn_count' => $count,
        ];
    }

    public function buildLedgerQuery(
        ?string $type = null,
        ?string $category = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?string $search = null
    ): Builder {
        return TransactionLedger::query()
            ->with(['booking.customer', 'recordedBy'])
            ->when($type && in_array($type, ['Money_In', 'Money_Out'], true), fn (Builder $q) => $q->where('transaction_type', $type))
            ->when($category && trim($category) !== '', fn (Builder $q) => $q->where('category', trim($category)))
            ->when($dateFrom, fn (Builder $q) => $q->whereDate('transaction_date', '>=', $dateFrom))
            ->when($dateTo, fn (Builder $q) => $q->whereDate('transaction_date', '<=', $dateTo))
            ->when($search && trim($search) !== '', function (Builder $q) use ($search): void {
                $needle = '%' . strtolower(trim($search)) . '%';
                $q->where(function (Builder $inner) use ($needle): void {
                    $inner->whereRaw('LOWER(description) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(category) LIKE ?', [$needle])
                        ->orWhereHas('booking', fn (Builder $b) => $b->whereRaw('LOWER(reference_code) LIKE ?', [$needle]));
                });
            })
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');
    }

    public function createExpense(array $data, int $userId): TransactionLedger
    {
        $amount = round((float) ($data['amount'] ?? 0), 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Expense amount must be greater than zero.');
        }

        $category = trim((string) ($data['category'] ?? 'Ingredients')) ?: 'Ingredients';
        $description = trim((string) ($data['description'] ?? ''));
        if ($description === '') {
            throw new InvalidArgumentException('Expense description is required.');
        }

        return TransactionLedger::create([
            'booking_id' => ! empty($data['booking_id']) ? (int) $data['booking_id'] : null,
            'transaction_type' => 'Money_Out',
            'category' => $category,
            'description' => $description,
            'amount' => $amount,
            'transaction_date' => Carbon::parse((string) ($data['transaction_date'] ?? now()->toDateString()))->toDateString(),
            'recorded_by_user_id' => $userId,
        ]);
    }

    public function updateExpense(TransactionLedger $txn, array $data): TransactionLedger
    {
        if ($txn->transaction_type !== 'Money_Out') {
            throw new InvalidArgumentException('Only manual expense entries can be edited here.');
        }

        $amount = round((float) ($data['amount'] ?? 0), 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Expense amount must be greater than zero.');
        }

        $txn->fill([
            'category' => trim((string) ($data['category'] ?? $txn->category)) ?: 'Ingredients',
            'description' => trim((string) ($data['description'] ?? $txn->description)),
            'amount' => $amount,
            'transaction_date' => Carbon::parse((string) ($data['transaction_date'] ?? $txn->transaction_date))->toDateString(),
            'booking_id' => array_key_exists('booking_id', $data) ? ($data['booking_id'] ? (int) $data['booking_id'] : null) : $txn->booking_id,
        ])->save();

        return $txn;
    }

    public function deleteExpense(TransactionLedger $txn): void
    {
        if ($txn->transaction_type !== 'Money_Out') {
            throw new InvalidArgumentException('Verified booking payment entries cannot be deleted directly.');
        }
        $txn->delete();
    }

    /**
     * Monthly sales, expenses & net profit series (compatible with PostgreSQL & SQLite).
     *
     * @return Collection<int, array{month:string, label:string, money_in:float, money_out:float, net_profit:float, bookings_count:int}>
     */
    public function getMonthlySalesSeries(string $dateFrom, string $dateTo): Collection
    {
        $txns = TransactionLedger::query()
            ->whereDate('transaction_date', '>=', $dateFrom)
            ->whereDate('transaction_date', '<=', $dateTo)
            ->get(['transaction_type', 'amount', 'transaction_date']);

        $bookings = Booking::query()
            ->whereDate('event_date', '>=', $dateFrom)
            ->whereDate('event_date', '<=', $dateTo)
            ->whereNotIn('status', ['Cancelled', 'Rejected'])
            ->get(['event_date']);

        $buckets = [];
        $cursor = Carbon::parse($dateFrom)->startOfMonth();
        $end = Carbon::parse($dateTo)->endOfMonth();
        while ($cursor->lte($end)) {
            $key = $cursor->format('Y-m');
            $buckets[$key] = [
                'month' => $key,
                'label' => $cursor->format('M Y'),
                'money_in' => 0.0,
                'money_out' => 0.0,
                'net_profit' => 0.0,
                'bookings_count' => 0,
            ];
            $cursor->addMonth();
        }

        foreach ($txns as $t) {
            $key = $t->transaction_date?->format('Y-m');
            if (! $key || ! isset($buckets[$key])) {
                continue;
            }
            if ($t->transaction_type === 'Money_In') {
                $buckets[$key]['money_in'] = round($buckets[$key]['money_in'] + (float) $t->amount, 2);
            } else {
                $buckets[$key]['money_out'] = round($buckets[$key]['money_out'] + (float) $t->amount, 2);
            }
        }

        foreach ($bookings as $b) {
            $key = $b->event_date?->format('Y-m');
            if ($key && isset($buckets[$key])) {
                $buckets[$key]['bookings_count']++;
            }
        }

        foreach ($buckets as &$row) {
            $row['net_profit'] = round($row['money_in'] - $row['money_out'], 2);
        }

        return collect(array_values($buckets));
    }

    /**
     * Revenue & count grouped by package / custom label.
     *
     * @return Collection<int, array{package_name:string, booking_count:int, total_quantity:int, gross_revenue:float}>
     */
    public function getSalesByPackage(string $dateFrom, string $dateTo): Collection
    {
        $bookings = Booking::with(['items.packageTier.package', 'items.addonTier.addon'])
            ->whereDate('event_date', '>=', $dateFrom)
            ->whereDate('event_date', '<=', $dateTo)
            ->whereNotIn('status', ['Cancelled', 'Rejected'])
            ->get();

        $stats = [];
        foreach ($bookings as $b) {
            if ($b->items->isEmpty()) {
                $name = $b->custom_package_label ?: 'Custom Grazing Table';
                if (! isset($stats[$name])) {
                    $stats[$name] = ['package_name' => $name, 'booking_count' => 0, 'total_quantity' => 0, 'gross_revenue' => 0.0];
                }
                $stats[$name]['booking_count']++;
                $stats[$name]['total_quantity']++;
                $stats[$name]['gross_revenue'] = round($stats[$name]['gross_revenue'] + (float) $b->total_price, 2);
                continue;
            }

            $seenInBooking = [];
            foreach ($b->items as $item) {
                $name = match ($item->item_type) {
                    'Package' => $item->packageTier?->package?->name ?? 'Grazing Package',
                    'Addon' => 'Add-on: ' . ($item->addonTier?->addon?->name ?? 'Add-on'),
                    default => $item->custom_label ?: 'Custom Item',
                };
                if (! isset($stats[$name])) {
                    $stats[$name] = ['package_name' => $name, 'booking_count' => 0, 'total_quantity' => 0, 'gross_revenue' => 0.0];
                }
                if (! isset($seenInBooking[$name])) {
                    $stats[$name]['booking_count']++;
                    $seenInBooking[$name] = true;
                }
                $stats[$name]['total_quantity'] += (int) $item->quantity;
                $stats[$name]['gross_revenue'] = round($stats[$name]['gross_revenue'] + ((float) $item->unit_price * (int) $item->quantity), 2);
            }
        }

        return collect(array_values($stats))->sortByDesc('gross_revenue')->values();
    }

    /**
     * Per-event profitability table.
     */
    public function getPerEventReport(string $dateFrom, string $dateTo): Collection
    {
        return Booking::with(['customer', 'items.packageTier.package'])
            ->whereDate('event_date', '>=', $dateFrom)
            ->whereDate('event_date', '<=', $dateTo)
            ->orderByDesc('event_date')
            ->get()
            ->map(function (Booking $b): array {
                $expenses = (float) TransactionLedger::query()
                    ->where('booking_id', $b->id)
                    ->where('transaction_type', 'Money_Out')
                    ->sum('amount');

                return [
                    'id' => $b->id,
                    'reference_code' => $b->reference_code,
                    'event_date' => $b->event_date?->toDateString(),
                    'client_name' => $b->customer?->full_name ?? 'Guest',
                    'event_type' => $b->event_type,
                    'status' => $b->status,
                    'total_price' => (float) $b->total_price,
                    'amount_paid' => (float) $b->amount_paid_total,
                    'balance_due' => (float) $b->balance_due,
                    'linked_expenses' => round($expenses, 2),
                    'estimated_net' => round((float) $b->amount_paid_total - $expenses, 2),
                ];
            });
    }
}
