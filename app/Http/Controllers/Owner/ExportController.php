<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\FinanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(private readonly FinanceService $financeService) {}

    public function csv(Request $request): StreamedResponse
    {
        $type = (string) $request->query('type', 'cashflow');
        $dateFrom = $request->query('date_from') ?: Carbon::now()->startOfYear()->toDateString();
        $dateTo = $request->query('date_to') ?: Carbon::now()->endOfMonth()->toDateString();

        $filename = "mardis-{$type}-{$dateFrom}-to-{$dateTo}.csv";

        return response()->streamDownload(function () use ($type, $dateFrom, $dateTo): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");

            switch ($type) {
                case 'sales':
                    fputcsv($out, ['Package / Item', 'Bookings', 'Total Qty', 'Gross Revenue (PHP)']);
                    foreach ($this->financeService->getSalesByPackage($dateFrom, $dateTo) as $row) {
                        fputcsv($out, [
                            $row['package_name'],
                            $row['booking_count'],
                            $row['total_quantity'],
                            number_format((float) $row['gross_revenue'], 2, '.', ''),
                        ]);
                    }
                    break;

                case 'bookings':
                    fputcsv($out, ['Ref Code', 'Event Date', 'Client', 'Event Type', 'Status', 'Total Price', 'Paid', 'Balance Due', 'Expenses', 'Est. Net']);
                    foreach ($this->financeService->getPerEventReport($dateFrom, $dateTo) as $row) {
                        fputcsv($out, [
                            $row['reference_code'],
                            $row['event_date'],
                            $row['client_name'],
                            $row['event_type'],
                            $row['status'],
                            number_format((float) $row['total_price'], 2, '.', ''),
                            number_format((float) $row['amount_paid'], 2, '.', ''),
                            number_format((float) $row['balance_due'], 2, '.', ''),
                            number_format((float) $row['linked_expenses'], 2, '.', ''),
                            number_format((float) $row['estimated_net'], 2, '.', ''),
                        ]);
                    }
                    break;

                case 'expenses':
                    fputcsv($out, ['Date', 'Category', 'Description', 'Booking Ref', 'Amount (PHP)']);
                    $rows = $this->financeService->buildLedgerQuery('Money_Out', null, $dateFrom, $dateTo)->get();
                    foreach ($rows as $txn) {
                        fputcsv($out, [
                            $txn->transaction_date?->toDateString(),
                            $txn->category,
                            $txn->description,
                            $txn->booking?->reference_code ?? '',
                            number_format((float) $txn->amount, 2, '.', ''),
                        ]);
                    }
                    break;

                case 'cashflow':
                default:
                    fputcsv($out, ['Date', 'Type', 'Category', 'Description', 'Booking Ref', 'Amount (PHP)']);
                    $rows = $this->financeService->buildLedgerQuery(null, null, $dateFrom, $dateTo)->get();
                    foreach ($rows as $txn) {
                        fputcsv($out, [
                            $txn->transaction_date?->toDateString(),
                            $txn->transaction_type,
                            $txn->category,
                            $txn->description,
                            $txn->booking?->reference_code ?? '',
                            number_format((float) $txn->amount, 2, '.', ''),
                        ]);
                    }
                    break;
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
