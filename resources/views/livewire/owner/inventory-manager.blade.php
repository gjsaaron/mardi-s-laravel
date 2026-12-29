<div>
    <div class="card brand-card rounded-4 shadow-sm p-3 p-md-4 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-medium mb-1">Search Consumables</label>
                <input type="search" wire:model.live.debounce.300ms="search" class="form-control" placeholder="Cheese, crackers, bamboo plates...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium mb-1">Category</label>
                <select wire:model.live="categoryFilter" class="form-select">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}">{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-3 pb-1">
                <div class="form-check">
                    <input id="invLowOnly" type="checkbox" wire:model.live="lowStockOnly" class="form-check-input">
                    <label for="invLowOnly" class="form-check-label small">Low Stock Only</label>
                </div>
                <div class="form-check">
                    <input id="invInactive" type="checkbox" wire:model.live="showInactive" class="form-check-input">
                    <label for="invInactive" class="form-check-label small">Show Inactive</label>
                </div>
            </div>
            <div class="col-md-2">
                <button type="button" wire:click="openCreateModal" class="btn btn-brand w-100">
                    <i class="bi bi-plus-lg me-1"></i>Add Item
                </button>
            </div>
        </div>
    </div>

    <div class="card brand-card rounded-4 shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Consumable Item</th>
                        <th>Category</th>
                        <th class="text-end">Current Stock</th>
                        <th class="text-end">Reorder At</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $inv)
                        <tr>
                            <td class="fw-semibold">{{ $inv->item_name }}</td>
                            <td><span class="badge text-bg-light border text-dark">{{ $inv->category }}</span></td>
                            <td class="text-end fw-bold">{{ $inv->current_stock }} {{ $inv->unit_of_measure }}</td>
                            <td class="text-end text-muted-brand">{{ $inv->reorder_threshold }} {{ $inv->unit_of_measure }}</td>
                            <td>
                                @if(! $inv->is_active)
                                    <span class="badge text-bg-secondary">Inactive</span>
                                @elseif($inv->isLowStock())
                                    <span class="badge text-bg-danger">Low Stock</span>
                                @else
                                    <span class="badge text-bg-success">In Stock</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" wire:click="openAdjustModal({{ $inv->id }})" class="btn btn-brand btn-sm">Adjust</button>
                                <button type="button" wire:click="openEditModal({{ $inv->id }})" class="btn btn-brand-outline btn-sm">Edit</button>
                                <button type="button" wire:click="$set('logsItemId', {{ $inv->id }})" class="btn btn-brand-outline btn-sm" title="Stock history"><i class="bi bi-clock-history"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted-brand py-5">No inventory items found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($items->hasPages())
            <div class="p-3 border-top">{{ $items->links() }}</div>
        @endif
    </div>

    <!-- Add/Edit Item Modal -->
    @if($showItemModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.45);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0">
                    <div class="modal-header">
                        <h2 class="modal-title h5">{{ $editingId ? 'Edit Inventory Item' : 'Add Consumable Item' }}</h2>
                        <button type="button" class="btn-close" wire:click="$set('showItemModal', false)"></button>
                    </div>
                    <form wire:submit="saveItem">
                        <div class="modal-body row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-medium">Item Name *</label>
                                <input type="text" wire:model="itemName" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-medium">Category *</label>
                                <input type="text" wire:model="category" class="form-control" placeholder="Cheese, Cold Cuts, Disposables..." required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-medium">Unit of Measure *</label>
                                <input type="text" wire:model="unitOfMeasure" class="form-control" placeholder="pcs, packs, kg, jars" required>
                            </div>
                            @if(! $editingId)
                                <div class="col-md-6">
                                    <label class="form-label small fw-medium">Opening Stock</label>
                                    <input type="number" step="0.01" min="0" wire:model="currentStock" class="form-control" required>
                                </div>
                            @endif
                            <div class="col-md-6">
                                <label class="form-label small fw-medium">Reorder Threshold *</label>
                                <input type="number" step="0.01" min="0" wire:model="reorderThreshold" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input id="itemActiveCheck" type="checkbox" wire:model="isActive" class="form-check-input">
                                    <label for="itemActiveCheck" class="form-check-label small">Active item</label>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-brand-outline" wire:click="$set('showItemModal', false)">Cancel</button>
                            <button type="submit" class="btn btn-brand">Save Item</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Adjust Stock Modal -->
    @if($showAdjustModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.45);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0">
                    <div class="modal-header">
                        <h2 class="modal-title h5">Adjust Stock &mdash; {{ $adjustItemName }}</h2>
                        <button type="button" class="btn-close" wire:click="$set('showAdjustModal', false)"></button>
                    </div>
                    <form wire:submit="applyAdjustment">
                        <div class="modal-body row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-medium">Change Type</label>
                                <select wire:model="adjustType" class="form-select">
                                    <option value="Stock_In">Stock In / Restock (+)</option>
                                    <option value="Manual_Usage">Manual Usage (-)</option>
                                    <option value="Spoilage_Adjustment">Spoilage / Waste (-)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-medium">Quantity *</label>
                                <input type="number" step="0.01" wire:model="adjustDelta" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-medium">Remarks</label>
                                <input type="text" wire:model="adjustRemarks" class="form-control" placeholder="Supplier delivery, count correction...">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-brand-outline" wire:click="$set('showAdjustModal', false)">Cancel</button>
                            <button type="submit" class="btn btn-brand">Update Stock</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Logs Modal -->
    @if($logsItemId)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.45);">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content rounded-4 border-0">
                    <div class="modal-header">
                        <h2 class="modal-title h5">Stock Audit History</h2>
                        <button type="button" class="btn-close" wire:click="$set('logsItemId', null)"></button>
                    </div>
                    <div class="modal-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0 small">
                                <thead class="table-light"><tr><th>Date</th><th>Type</th><th class="text-end">Delta</th><th class="text-end">Resulting</th><th>Remarks</th></tr></thead>
                                <tbody>
                                    @forelse($logs as $log)
                                        <tr>
                                            <td>{{ $log->created_at?->format('M j, Y g:i A') }}</td>
                                            <td><span class="badge text-bg-light border text-dark">{{ $log->change_type }}</span></td>
                                            <td class="text-end fw-semibold {{ (float) $log->quantity_change >= 0 ? 'text-success' : 'text-danger' }}">
                                                {{ (float) $log->quantity_change >= 0 ? '+' : '' }}{{ $log->quantity_change }}
                                            </td>
                                            <td class="text-end">{{ $log->resulting_stock }}</td>
                                            <td>{{ $log->remarks }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center text-muted-brand py-4">No movement logs recorded yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
