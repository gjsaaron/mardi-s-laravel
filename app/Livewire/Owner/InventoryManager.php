<?php

namespace App\Livewire\Owner;

use App\Models\InventoryItem;
use App\Models\InventoryLog;
use App\Services\InventoryService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('layouts.owner', ['currentPage' => 'inventory', 'ownerPageHeading' => 'Inventory & Consumables'])]
class InventoryManager extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';
    public string $categoryFilter = '';
    public bool $lowStockOnly = false;
    public bool $showInactive = false;

    // Create / Edit item modal
    public bool $showItemModal = false;
    public ?int $editingId = null;
    public string $itemName = '';
    public string $category = 'Ingredients';
    public string $unitOfMeasure = 'pcs';
    public string $currentStock = '0';
    public string $reorderThreshold = '5';
    public bool $isActive = true;

    // Stock adjustment modal
    public bool $showAdjustModal = false;
    public ?int $adjustItemId = null;
    public string $adjustItemName = '';
    public string $adjustType = 'Stock_In';
    public string $adjustDelta = '';
    public string $adjustRemarks = '';

    // Logs modal
    public ?int $logsItemId = null;

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingCategoryFilter(): void { $this->resetPage(); }
    public function updatingLowStockOnly(): void { $this->resetPage(); }

    public function openCreateModal(): void
    {
        $this->reset(['editingId', 'itemName', 'currentStock']);
        $this->category = 'Ingredients';
        $this->unitOfMeasure = 'pcs';
        $this->currentStock = '0';
        $this->reorderThreshold = '5';
        $this->isActive = true;
        $this->showItemModal = true;
    }

    public function openEditModal(int $id): void
    {
        $item = InventoryItem::findOrFail($id);
        $this->editingId = $item->id;
        $this->itemName = $item->item_name;
        $this->category = $item->category;
        $this->unitOfMeasure = $item->unit_of_measure;
        $this->currentStock = (string) (float) $item->current_stock;
        $this->reorderThreshold = (string) (float) $item->reorder_threshold;
        $this->isActive = (bool) $item->is_active;
        $this->showItemModal = true;
    }

    public function saveItem(): void
    {
        $this->validate([
            'itemName' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'unitOfMeasure' => ['required', 'string', 'max:40'],
            'currentStock' => ['required', 'numeric', 'min:0'],
            'reorderThreshold' => ['required', 'numeric', 'min:0'],
        ]);

        if ($this->editingId) {
            $item = InventoryItem::findOrFail($this->editingId);
            $item->update([
                'item_name' => trim($this->itemName),
                'category' => trim($this->category),
                'unit_of_measure' => trim($this->unitOfMeasure),
                'reorder_threshold' => round((float) $this->reorderThreshold, 2),
                'is_active' => $this->isActive,
            ]);
            $msg = 'Inventory item updated.';
        } else {
            $item = InventoryItem::create([
                'item_name' => trim($this->itemName),
                'category' => trim($this->category),
                'unit_of_measure' => trim($this->unitOfMeasure),
                'current_stock' => round((float) $this->currentStock, 2),
                'reorder_threshold' => round((float) $this->reorderThreshold, 2),
                'is_active' => $this->isActive,
            ]);
            if ((float) $item->current_stock > 0) {
                InventoryLog::create([
                    'inventory_item_id' => $item->id,
                    'change_type' => 'Restock',
                    'quantity_change' => (float) $item->current_stock,
                    'resulting_stock' => (float) $item->current_stock,
                    'user_id' => auth()->id(),
                    'remarks' => 'Initial stock balance',
                ]);
            }
            $msg = 'Inventory item added.';
        }

        $this->showItemModal = false;
        $this->dispatch('toast', message: $msg, type: 'success');
    }

    public function openAdjustModal(int $id): void
    {
        $item = InventoryItem::findOrFail($id);
        $this->adjustItemId = $item->id;
        $this->adjustItemName = $item->item_name;
        $this->adjustType = 'Stock_In';
        $this->adjustDelta = '';
        $this->adjustRemarks = '';
        $this->showAdjustModal = true;
    }

    public function applyAdjustment(InventoryService $inventoryService): void
    {
        $this->validate([
            'adjustDelta' => ['required', 'numeric', 'min:0.01'],
            'adjustType' => ['required', 'in:Stock_In,Manual_Usage,Spoilage_Adjustment'],
            'adjustRemarks' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $item = InventoryItem::findOrFail($this->adjustItemId);
            $qty = abs((float) $this->adjustDelta);

            $inventoryService->adjustStock($item, $this->adjustType, $qty, $this->adjustRemarks ?: null, (int) auth()->id());
            $this->showAdjustModal = false;
            $this->dispatch('toast', message: 'Stock level updated.', type: 'success');
        } catch (Throwable $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'danger');
        }
    }

    public function render()
    {
        $items = InventoryItem::query()
            ->when(! $this->showInactive, fn ($q) => $q->where('is_active', true))
            ->when($this->lowStockOnly, fn ($q) => $q->whereColumn('current_stock', '<=', 'reorder_threshold'))
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category', $this->categoryFilter))
            ->when(trim($this->search) !== '', fn ($q) => $q->whereRaw('LOWER(item_name) LIKE ?', ['%' . strtolower(trim($this->search)) . '%']))
            ->orderBy('item_name')
            ->paginate(15);

        $categories = InventoryItem::query()->distinct()->orderBy('category')->pluck('category');
        $logs = $this->logsItemId
            ? InventoryLog::with('user')->where('inventory_item_id', $this->logsItemId)->latest('created_at')->limit(30)->get()
            : collect();

        return view('livewire.owner.inventory-manager', [
            'items' => $items,
            'categories' => $categories,
            'logs' => $logs,
        ]);
    }
}
