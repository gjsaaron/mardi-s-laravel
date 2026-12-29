<div>
    <!-- Date Filter & CSV Export Bar -->
    <div class="card brand-card rounded-4 shadow-sm p-3 p-md-4 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-medium mb-1">From Date</label>
                <input type="date" wire:model.live="dateFrom" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium mb-1">To Date</label>
                <input type="date" wire:model.live="dateTo" class="form-control form-control-sm">
            </div>
            <div class="col-md-6 d-flex flex-wrap justify-content-md-end gap-2">
                <a href="{{ route('owner.exports.csv', ['type' => 'cashflow', 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}" class="btn btn-brand-outline btn-sm">
                    <i class="bi bi-download me-1"></i>Cashflow CSV
                </a>
                <a href="{{ route('owner.exports.csv', ['type' => 'sales', 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}" class="btn btn-brand-outline btn-sm">
                    <i class="bi bi-download me-1"></i>Sales CSV
                </a>
                <a href="{{ route('owner.exports.csv', ['type' => 'bookings', 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}" class="btn btn-brand-outline btn-sm">
                    <i class="bi bi-download me-1"></i>Bookings CSV
                </a>
            </div>
        </div>
    </div>

    <!-- Period Summary -->
    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="card brand-card rounded-4 shadow-sm p-3"><div class="small text-muted-brand">Gross Revenue</div><div class="fs-4 fw-bold text-success">₱{{ number_format($summary['money_in'], 2) }}</div></div></div>
        <div class="col-md-4"><div class="card brand-card rounded-4 shadow-sm p-3"><div class="small text-muted-brand">Expenses &amp; Refunds</div><div class="fs-4 fw-bold text-danger">₱{{ number_format($summary['money_out'], 2) }}</div></div></div>
        <div class="col-md-4"><div class="card brand-card rounded-4 shadow-sm p-3"><div class="small text-muted-brand">Net Profit</div><div class="fs-4 fw-bold text-primary-brand">₱{{ number_format($summary['net_profit'], 2) }}</div></div></div>
    </div>

    <!-- Tabs -->
    <div class="card brand-card rounded-4 shadow-sm p-4 mb-4">
        <ul class="nav nav-pills gap-2 mb-4">
            <li class="nav-item"><button type="button" wire:click="$set('activeTab', 'monthly')" class="nav-link {{ $activeTab === 'monthly' ? 'active bg-dark' : 'text-dark border' }}">Monthly Performance</button></li>
            <li class="nav-item"><button type="button" wire:click="$set('activeTab', 'packages')" class="nav-link {{ $activeTab === 'packages' ? 'active bg-dark' : 'text-dark border' }}">By Package</button></li>
            <li class="nav-item"><button type="button" wire:click="$set('activeTab', 'events')" class="nav-link {{ $activeTab === 'events' ? 'active bg-dark' : 'text-dark border' }}">Per Event</button></li>
            <li class="nav-item"><button type="button" wire:click="$set('activeTab', 'import')" class="nav-link {{ $activeTab === 'import' ? 'active bg-dark' : 'text-dark border' }}">Historical Excel Import (.xlsx)</button></li>
        </ul>

        @if($activeTab === 'monthly')
            <div class="table-responsive">
                <table class="table align-middle small mb-0">
                    <thead class="table-light"><tr><th>Month</th><th class="text-center">Events</th><th class="text-end">Revenue</th><th class="text-end">Expenses</th><th class="text-end">Net Profit</th></tr></thead>
                    <tbody>
                        @foreach($monthlySeries as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row['label'] }}</td>
                                <td class="text-center">{{ $row['bookings_count'] }}</td>
                                <td class="text-end text-success fw-semibold">₱{{ number_format($row['money_in'], 2) }}</td>
                                <td class="text-end text-danger">₱{{ number_format($row['money_out'], 2) }}</td>
                                <td class="text-end fw-bold">₱{{ number_format($row['net_profit'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @elseif($activeTab === 'packages')
            <div class="table-responsive">
                <table class="table align-middle small mb-0">
                    <thead class="table-light"><tr><th>Package / Item</th><th class="text-center">Bookings</th><th class="text-center">Units</th><th class="text-end">Gross Sales</th></tr></thead>
                    <tbody>
                        @forelse($byPackage as $p)
                            <tr>
                                <td class="fw-semibold">{{ $p['package_name'] }}</td>
                                <td class="text-center">{{ $p['booking_count'] }}</td>
                                <td class="text-center">{{ $p['total_quantity'] }}</td>
                                <td class="text-end fw-bold">₱{{ number_format($p['gross_revenue'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted-brand py-4">No bookings in this range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @elseif($activeTab === 'events')
            <div class="table-responsive">
                <table class="table align-middle small mb-0">
                    <thead class="table-light"><tr><th>Ref</th><th>Date</th><th>Client &amp; Event</th><th class="text-end">Paid</th><th class="text-end">Expenses</th><th class="text-end">Est. Net</th></tr></thead>
                    <tbody>
                        @forelse($perEvent as $ev)
                            <tr>
                                <td class="font-monospace"><a href="{{ route('owner.bookings.show', $ev['id']) }}" wire:navigate>{{ $ev['reference_code'] }}</a></td>
                                <td class="text-nowrap">{{ $ev['event_date'] }}</td>
                                <td>{{ $ev['client_name'] }} <span class="text-muted-brand">({{ $ev['event_type'] }})</span></td>
                                <td class="text-end text-success">₱{{ number_format($ev['amount_paid'], 2) }}</td>
                                <td class="text-end text-danger">₱{{ number_format($ev['linked_expenses'], 2) }}</td>
                                <td class="text-end fw-bold">₱{{ number_format($ev['estimated_net'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted-brand py-4">No events in this date range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div style="max-width: 720px;">
                <p class="small text-muted-brand mb-3">
                    Upload a historical <code>.xlsx</code> workbook (supports <strong>Mardis.xlsx GRAZING</strong> tab or 3-tab <strong>Bookings / Stock / Expenses</strong> workbooks). Preview rows before committing atomically to PostgreSQL.
                </p>
                <form wire:submit="previewImport" class="d-flex flex-wrap gap-2 mb-4">
                    <input type="file" wire:model="excelFile" accept=".xlsx" class="form-control" style="max-width: 380px;" required>
                    <button type="submit" class="btn btn-brand">Parse &amp; Preview</button>
                </form>

                @if($importPreview)
                    <div class="border rounded-4 p-4 bg-light mb-3">
                        <h3 class="h6 mb-2">Staged Preview Ready</h3>
                        <div class="d-flex flex-wrap gap-3 small mb-3">
                            <span>Bookings: <strong>{{ $importPreview['summary']['bookings_valid'] }}</strong></span>
                            <span>Stock items: <strong>{{ $importPreview['summary']['stock_valid'] }}</strong></span>
                            <span>Expenses: <strong>{{ $importPreview['summary']['expenses_valid'] }}</strong></span>
                            <span class="text-danger">Skipped rows: <strong>{{ $importPreview['summary']['error_count'] }}</strong></span>
                        </div>
                        <button type="button" wire:click="commitImport" class="btn btn-success">
                            <i class="bi bi-database-add me-1"></i>Commit Import to Database
                        </button>
                    </div>
                @endif

                @if($importResult)
                    <div class="alert alert-success rounded-4 small">
                        Imported <strong>{{ $importResult['imported_bookings'] }}</strong> booking(s),
                        <strong>{{ $importResult['imported_customers'] }}</strong> customer(s),
                        <strong>{{ $importResult['imported_stock'] }}</strong> stock item(s),
                        <strong>{{ $importResult['imported_expenses'] }}</strong> expense(s)
                        (Skipped {{ $importResult['skipped_duplicates'] }} duplicate(s)).
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
