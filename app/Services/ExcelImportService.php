<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\InventoryLog;
use App\Models\TransactionLedger;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class ExcelImportService
{
    public function __construct(private readonly BookingService $bookingService) {}

    /**
     * @return array<string, mixed>
     */
    public function preview(UploadedFile $file): array
    {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('Valid .xlsx file upload is required.');
        }

        $sheets = XlsxReader::readFile($file->getRealPath());
        if (count($sheets) === 0) {
            throw new InvalidArgumentException('Excel workbook contains no readable sheets.');
        }

        $bookings = [];
        $stock = [];
        $expenses = [];
        $errors = [];

        foreach ($sheets as $sheetName => $rows) {
            if (count($rows) < 2) {
                continue;
            }
            $normName = strtolower(trim($sheetName));
            $headers = array_map(static fn ($h) => strtoupper(trim((string) $h)), $rows[0]);

            if (str_contains($normName, 'grazing') || (in_array('TYPE OF EVENTS', $headers, true) && in_array('CLIENT', $headers, true))) {
                $this->parseGrazingSheet($sheetName, $rows, $headers, $bookings, $errors);
            } elseif (str_contains($normName, 'booking')) {
                $this->parseStandardBookingsSheet($sheetName, $rows, $headers, $bookings, $errors);
            } elseif (str_contains($normName, 'stock') || str_contains($normName, 'inventory')) {
                $this->parseStockSheet($sheetName, $rows, $headers, $stock, $errors);
            } elseif (str_contains($normName, 'expense')) {
                $this->parseExpensesSheet($sheetName, $rows, $headers, $expenses, $errors);
            }
        }

        if (empty($bookings) && empty($stock) && empty($expenses) && empty($errors)) {
            throw new InvalidArgumentException('No recognized Bookings, Stock, Expenses, or GRAZING tabs found.');
        }

        $token = Str::lower(bin2hex(random_bytes(16)));
        Storage::disk('imports')->put($token . '.json', json_encode([
            'bookings' => $bookings,
            'stock' => $stock,
            'expenses' => $expenses,
        ], JSON_UNESCAPED_SLASHES));

        return [
            'import_token' => $token,
            'summary' => [
                'bookings_valid' => count($bookings),
                'stock_valid' => count($stock),
                'expenses_valid' => count($expenses),
                'error_count' => count($errors),
            ],
            'preview_rows' => [
                'bookings' => array_slice($bookings, 0, 20),
                'stock' => array_slice($stock, 0, 20),
                'expenses' => array_slice($expenses, 0, 20),
            ],
            'errors' => array_slice($errors, 0, 50),
        ];
    }

    /**
     * @return array<string, int>
     */
    public function commit(string $importToken, int $userId): array
    {
        $cleanToken = preg_replace('/[^a-f0-9]/', '', strtolower(trim($importToken))) ?? '';
        if (strlen($cleanToken) !== 32 || ! Storage::disk('imports')->exists($cleanToken . '.json')) {
            throw new InvalidArgumentException('Import token not found or already committed.');
        }

        $decoded = json_decode((string) Storage::disk('imports')->get($cleanToken . '.json'), true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Corrupted import staging payload.');
        }

        $counts = DB::transaction(function () use ($decoded, $userId): array {
            $importedBookings = 0;
            $skippedDuplicates = 0;
            $importedCustomers = 0;
            $importedStock = 0;
            $importedExpenses = 0;

            foreach (($decoded['bookings'] ?? []) as $row) {
                $eventDate = $row['event_date'] ?? null;
                $fullName = trim((string) ($row['full_name'] ?? ''));
                if (! $eventDate || $fullName === '') {
                    continue;
                }

                $rawPhone = trim((string) ($row['phone'] ?? ''));
                $phoneNorm = PhoneHelper::normalize($rawPhone);
                if (strlen($phoneNorm) < 10) {
                    $hashDigits = substr(preg_replace('/[^0-9]/', '', md5(strtolower($fullName))) ?: '000000000', 0, 9);
                    $phoneNorm = '09' . str_pad($hashDigits, 9, '0', STR_PAD_LEFT);
                    $rawPhone = $rawPhone !== '' ? $rawPhone : $phoneNorm;
                }

                $customer = Customer::where('phone_normalized', $phoneNorm)->first();
                if (! $customer) {
                    $customer = Customer::create([
                        'full_name' => $fullName,
                        'phone_raw' => $rawPhone,
                        'phone_normalized' => $phoneNorm,
                    ]);
                    $importedCustomers++;
                }

                $duplicate = Booking::where('customer_id', $customer->id)
                    ->whereDate('event_date', $eventDate)
                    ->where('event_type', $row['event_type'] ?? 'Event')
                    ->exists();
                if ($duplicate) {
                    $skippedDuplicates++;
                    continue;
                }

                $year = (int) substr($eventDate, 0, 4);
                $refCode = ! empty($row['reference_code']) && ! Booking::where('reference_code', $row['reference_code'])->exists()
                    ? strtoupper((string) $row['reference_code'])
                    : $this->bookingService->generateReferenceCode($year ?: (int) date('Y'));

                $total = max(0.0, round((float) ($row['total_price'] ?? 0), 2));
                $paid = max(0.0, round((float) ($row['paid_amount'] ?? 0), 2));

                $booking = Booking::create([
                    'reference_code' => $refCode,
                    'customer_id' => $customer->id,
                    'event_type' => $row['event_type'] ?: 'Event',
                    'event_date' => $eventDate,
                    'event_location' => $row['event_location'] ?: 'Imported Record',
                    'booking_source' => 'Excel_Import',
                    'status' => $eventDate < now()->toDateString() ? 'Completed' : 'Confirmed',
                    'custom_package_label' => $row['package_label'] ?: 'Grazing Set',
                    'custom_pax_label' => $row['pax_label'] ?: null,
                    'total_price' => $total,
                    'down_payment_verified' => min($paid, $total),
                    'amount_paid_total' => $paid,
                ]);

                if ($paid > 0) {
                    TransactionLedger::create([
                        'booking_id' => $booking->id,
                        'transaction_type' => 'Money_In',
                        'category' => $paid >= $total ? 'Full Payment' : 'Down Payment',
                        'description' => "Imported payment ({$refCode} — {$fullName})",
                        'amount' => $paid,
                        'transaction_date' => $eventDate,
                        'recorded_by_user_id' => $userId,
                    ]);
                }

                $importedBookings++;
            }

            foreach (($decoded['stock'] ?? []) as $row) {
                $name = trim((string) ($row['item_name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $qty = max(0.0, round((float) ($row['quantity'] ?? 0), 2));
                $item = InventoryItem::whereRaw('LOWER(item_name) = ?', [strtolower($name)])->first();
                if (! $item) {
                    $item = InventoryItem::create([
                        'item_name' => $name,
                        'category' => $row['category'] ?: 'General',
                        'unit_of_measure' => $row['unit_of_measure'] ?: 'pcs',
                        'current_stock' => $qty,
                        'reorder_threshold' => max(0.0, round((float) ($row['reorder_threshold'] ?? 5), 2)),
                    ]);
                } else {
                    $item->current_stock = round((float) $item->current_stock + $qty, 2);
                    $item->save();
                }

                InventoryLog::create([
                    'inventory_item_id' => $item->id,
                    'change_type' => 'Import',
                    'quantity_change' => $qty,
                    'resulting_stock' => $item->current_stock,
                    'user_id' => $userId,
                    'remarks' => 'Excel historical stock import',
                ]);
                $importedStock++;
            }

            foreach (($decoded['expenses'] ?? []) as $row) {
                $amt = max(0.0, round((float) ($row['amount'] ?? 0), 2));
                if ($amt <= 0 || empty($row['transaction_date'])) {
                    continue;
                }
                TransactionLedger::create([
                    'transaction_type' => 'Money_Out',
                    'category' => $row['category'] ?: 'Ingredients',
                    'description' => $row['description'] ?: 'Imported Expense',
                    'amount' => $amt,
                    'transaction_date' => $row['transaction_date'],
                    'recorded_by_user_id' => $userId,
                ]);
                $importedExpenses++;
            }

            return [
                'imported_bookings' => $importedBookings,
                'skipped_duplicates' => $skippedDuplicates,
                'imported_customers' => $importedCustomers,
                'imported_stock' => $importedStock,
                'imported_expenses' => $importedExpenses,
            ];
        });

        Storage::disk('imports')->delete($cleanToken . '.json');

        return $counts;
    }

    private function parseFlexibleDate(string $raw): ?string
    {
        $t = trim($raw);
        if ($t === '') {
            return null;
        }
        if (is_numeric($t)) {
            return XlsxReader::excelSerialToDate((float) $t);
        }
        foreach (['Y-m-d', 'm/d/Y', 'n/j/Y', 'd/m/Y', 'M j, Y', 'F j, Y'] as $fmt) {
            $dt = DateTimeImmutable::createFromFormat($fmt, $t);
            if ($dt !== false) {
                return $dt->format('Y-m-d');
            }
        }
        $ts = strtotime($t);

        return $ts !== false ? date('Y-m-d', $ts) : null;
    }

    private function parseMoney(string $raw): float
    {
        $cleaned = preg_replace('/[^0-9.\-]/', '', $raw) ?? '';

        return is_numeric($cleaned) ? max(0.0, round((float) $cleaned, 2)) : 0.0;
    }

    private function findCol(array $headers, array $candidates): ?int
    {
        foreach ($candidates as $cand) {
            $idx = array_search(strtoupper($cand), $headers, true);
            if ($idx !== false) {
                return (int) $idx;
            }
        }

        return null;
    }

    private function parseGrazingSheet(string $sheetName, array $rows, array $headers, array &$bookings, array &$errors): void
    {
        $cDate = $this->findCol($headers, ['DATE', 'EVENT DATE']);
        $cType = $this->findCol($headers, ['TYPE OF EVENTS', 'EVENT TYPE']);
        $cPax = $this->findCol($headers, ['PAX']);
        $cPaid = $this->findCol($headers, ['PAID AMOUNT', 'PAID']);
        $cBal = $this->findCol($headers, ['BALANCE']);
        $cSet = $this->findCol($headers, ['SET', 'PACKAGE']);
        $cClient = $this->findCol($headers, ['CLIENT', 'CLIENT NAME']);
        $cPhone = $this->findCol($headers, ['PHONE', 'CONTACT']);
        $cLoc = $this->findCol($headers, ['LOCATION', 'VENUE']);

        for ($i = 1, $n = count($rows); $i < $n; $i++) {
            $r = $rows[$i];
            $date = $this->parseFlexibleDate($r[$cDate ?? -1] ?? '');
            $client = trim((string) ($r[$cClient ?? -1] ?? ''));
            if ($date === null || $client === '') {
                $errors[] = "{$sheetName} row " . ($i + 1) . ': Missing valid DATE or CLIENT.';
                continue;
            }
            $paid = $this->parseMoney($r[$cPaid ?? -1] ?? '0');
            $bal = $this->parseMoney($r[$cBal ?? -1] ?? '0');
            $bookings[] = [
                'full_name' => $client,
                'phone' => trim((string) ($r[$cPhone ?? -1] ?? '')),
                'event_type' => trim((string) ($r[$cType ?? -1] ?? '')) ?: 'Event',
                'event_date' => $date,
                'event_location' => trim((string) ($r[$cLoc ?? -1] ?? '')) ?: 'Imported Record',
                'package_label' => trim((string) ($r[$cSet ?? -1] ?? '')) ?: 'Grazing Set',
                'pax_label' => trim((string) ($r[$cPax ?? -1] ?? '')),
                'paid_amount' => $paid,
                'total_price' => round($paid + $bal, 2),
            ];
        }
    }

    private function parseStandardBookingsSheet(string $sheetName, array $rows, array $headers, array &$bookings, array &$errors): void
    {
        $cRef = $this->findCol($headers, ['REFERENCE_CODE', 'REFERENCE CODE']);
        $cName = $this->findCol($headers, ['FULL_NAME', 'CLIENT_NAME', 'CLIENT', 'NAME']);
        $cPhone = $this->findCol($headers, ['PHONE', 'CONTACT']);
        $cType = $this->findCol($headers, ['EVENT_TYPE', 'EVENT TYPE']);
        $cDate = $this->findCol($headers, ['EVENT_DATE', 'EVENT DATE', 'DATE']);
        $cLoc = $this->findCol($headers, ['EVENT_LOCATION', 'LOCATION']);
        $cPkg = $this->findCol($headers, ['PACKAGE_LABEL', 'PACKAGE', 'SET']);
        $cPax = $this->findCol($headers, ['PAX_LABEL', 'PAX']);
        $cTotal = $this->findCol($headers, ['TOTAL_PRICE', 'TOTAL']);
        $cPaid = $this->findCol($headers, ['PAID_AMOUNT', 'AMOUNT_PAID']);

        for ($i = 1, $n = count($rows); $i < $n; $i++) {
            $r = $rows[$i];
            $date = $this->parseFlexibleDate($r[$cDate ?? -1] ?? '');
            $name = trim((string) ($r[$cName ?? -1] ?? ''));
            if ($date === null || $name === '') {
                $errors[] = "{$sheetName} row " . ($i + 1) . ': Missing valid event_date or full_name.';
                continue;
            }
            $bookings[] = [
                'reference_code' => trim((string) ($r[$cRef ?? -1] ?? '')),
                'full_name' => $name,
                'phone' => trim((string) ($r[$cPhone ?? -1] ?? '')),
                'event_type' => trim((string) ($r[$cType ?? -1] ?? '')) ?: 'Event',
                'event_date' => $date,
                'event_location' => trim((string) ($r[$cLoc ?? -1] ?? '')) ?: 'Imported Record',
                'package_label' => trim((string) ($r[$cPkg ?? -1] ?? '')) ?: 'Grazing Set',
                'pax_label' => trim((string) ($r[$cPax ?? -1] ?? '')),
                'total_price' => $this->parseMoney($r[$cTotal ?? -1] ?? '0'),
                'paid_amount' => $this->parseMoney($r[$cPaid ?? -1] ?? '0'),
            ];
        }
    }

    private function parseStockSheet(string $sheetName, array $rows, array $headers, array &$stock, array &$errors): void
    {
        $cItem = $this->findCol($headers, ['ITEM_NAME', 'ITEM NAME', 'ITEM']);
        $cCat = $this->findCol($headers, ['CATEGORY']);
        $cUnit = $this->findCol($headers, ['UNIT_OF_MEASURE', 'UNIT']);
        $cQty = $this->findCol($headers, ['QUANTITY', 'CURRENT_STOCK', 'STOCK']);
        $cThresh = $this->findCol($headers, ['REORDER_THRESHOLD', 'THRESHOLD']);

        for ($i = 1, $n = count($rows); $i < $n; $i++) {
            $r = $rows[$i];
            $item = trim((string) ($r[$cItem ?? -1] ?? ''));
            if ($item === '') {
                $errors[] = "{$sheetName} row " . ($i + 1) . ': Missing item_name.';
                continue;
            }
            $stock[] = [
                'item_name' => $item,
                'category' => trim((string) ($r[$cCat ?? -1] ?? '')) ?: 'General',
                'unit_of_measure' => trim((string) ($r[$cUnit ?? -1] ?? '')) ?: 'pcs',
                'quantity' => $this->parseMoney($r[$cQty ?? -1] ?? '0'),
                'reorder_threshold' => $this->parseMoney($r[$cThresh ?? -1] ?? '0'),
            ];
        }
    }

    private function parseExpensesSheet(string $sheetName, array $rows, array $headers, array &$expenses, array &$errors): void
    {
        $cDate = $this->findCol($headers, ['TRANSACTION_DATE', 'DATE']);
        $cCat = $this->findCol($headers, ['CATEGORY']);
        $cDesc = $this->findCol($headers, ['DESCRIPTION', 'REMARKS']);
        $cAmt = $this->findCol($headers, ['AMOUNT']);

        for ($i = 1, $n = count($rows); $i < $n; $i++) {
            $r = $rows[$i];
            $date = $this->parseFlexibleDate($r[$cDate ?? -1] ?? '');
            $amt = $this->parseMoney($r[$cAmt ?? -1] ?? '0');
            if ($date === null || $amt <= 0) {
                $errors[] = "{$sheetName} row " . ($i + 1) . ': Missing valid transaction_date or positive amount.';
                continue;
            }
            $expenses[] = [
                'transaction_date' => $date,
                'category' => trim((string) ($r[$cCat ?? -1] ?? '')) ?: 'Ingredients',
                'description' => trim((string) ($r[$cDesc ?? -1] ?? '')) ?: 'Imported Expense',
                'amount' => $amt,
            ];
        }
    }
}
