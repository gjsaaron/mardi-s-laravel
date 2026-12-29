<?php

namespace App\Livewire\Owner;

use App\Services\ExcelImportService;
use App\Services\FinanceService;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

#[Layout('layouts.owner', ['currentPage' => 'reports', 'ownerPageHeading' => 'Sales Reports & Excel Import'])]
class ReportsCenter extends Component
{
    use WithFileUploads;

    public string $activeTab = 'monthly';
    public string $dateFrom = '';
    public string $dateTo = '';

    // Excel Importer state
    public $excelFile = null;
    public ?array $importPreview = null;
    public ?array $importResult = null;

    public function mount(): void
    {
        $now = Carbon::now(config('app.timezone', 'Asia/Manila'));
        $this->dateFrom = $now->copy()->startOfYear()->toDateString();
        $this->dateTo = $now->copy()->endOfMonth()->toDateString();
    }

    public function previewImport(ExcelImportService $importService): void
    {
        $this->validate([
            'excelFile' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ]);

        try {
            $this->importPreview = $importService->preview($this->excelFile);
            $this->importResult = null;
            $this->dispatch('toast', message: 'Workbook parsed! Review counts and click Commit Import.', type: 'success');
        } catch (Throwable $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'danger');
        }
    }

    public function commitImport(ExcelImportService $importService): void
    {
        if (! $this->importPreview || empty($this->importPreview['import_token'])) {
            return;
        }

        try {
            $this->importResult = $importService->commit((string) $this->importPreview['import_token'], (int) auth()->id());
            $this->importPreview = null;
            $this->excelFile = null;
            $this->dispatch('toast', message: 'Historical data imported successfully!', type: 'success');
        } catch (Throwable $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'danger');
        }
    }

    public function render(FinanceService $financeService)
    {
        $summary = $financeService->getCashflowSummary($this->dateFrom, $this->dateTo);
        $monthlySeries = $financeService->getMonthlySalesSeries($this->dateFrom, $this->dateTo);
        $byPackage = $financeService->getSalesByPackage($this->dateFrom, $this->dateTo);
        $perEvent = $financeService->getPerEventReport($this->dateFrom, $this->dateTo);

        return view('livewire.owner.reports-center', [
            'summary' => $summary,
            'monthlySeries' => $monthlySeries,
            'byPackage' => $byPackage,
            'perEvent' => $perEvent,
        ]);
    }
}
