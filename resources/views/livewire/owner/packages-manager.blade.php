<div>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="btn-group">
            <button type="button" wire:click="$set('tab', 'packages')" class="btn {{ $tab === 'packages' ? 'btn-brand' : 'btn-brand-outline' }}">Grazing Packages</button>
            <button type="button" wire:click="$set('tab', 'addons')" class="btn {{ $tab === 'addons' ? 'btn-brand' : 'btn-brand-outline' }}">Add-ons</button>
        </div>
        @if($tab === 'packages')
            <button type="button" wire:click="openPackageModal" class="btn btn-brand"><i class="bi bi-plus-lg me-1"></i>New Package</button>
        @else
            <button type="button" wire:click="openAddonModal" class="btn btn-brand"><i class="bi bi-plus-lg me-1"></i>New Add-on</button>
        @endif
    </div>

    @if($tab === 'packages')
        <div class="row g-4">
            @foreach($packages as $entry)
                @php $pkg = $entry['model']; $imgs = $entry['images']; @endphp
                <div class="col-lg-6">
                    <div class="card brand-card rounded-4 shadow-sm h-100 overflow-hidden">
                        <div class="row g-0 h-100">
                            <div class="col-sm-4">
                                <img src="{{ $imgs['hero'] }}" alt="{{ $pkg->name }}" class="w-100 h-100 object-fit-cover" style="min-height: 180px;">
                            </div>
                            <div class="col-sm-8 p-4 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <h2 class="h5 mb-0">{{ $pkg->name }}</h2>
                                    <span class="badge {{ $pkg->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $pkg->is_active ? 'Active' : 'Hidden' }}</span>
                                </div>
                                <p class="small text-muted-brand mb-3">{{ \Illuminate\Support\Str::limit($pkg->description, 110) }}</p>
                                <div class="d-flex flex-column gap-1 mb-3 small">
                                    @foreach($pkg->tiers as $t)
                                        <div class="d-flex justify-content-between align-items-center bg-light rounded-2 px-2 py-1">
                                            <span>{{ $t->pax_count }} pax</span>
                                            <div class="d-flex align-items-center gap-2">
                                                <strong>₱{{ number_format((float) $t->price, 0) }}</strong>
                                                <button type="button" wire:click="openMappingModal({{ $t->id }})" class="btn btn-link btn-sm p-0 text-decoration-none" title="Consumable recipe">
                                                    <i class="bi bi-box-seam"></i>
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="mt-auto">
                                    <button type="button" wire:click="openPackageModal({{ $pkg->id }})" class="btn btn-brand-outline btn-sm w-100">Edit Package, Tiers &amp; Photo</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="row g-4">
            @foreach($addons as $addon)
                <div class="col-md-6">
                    <div class="card brand-card rounded-4 shadow-sm p-4 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <h2 class="h5 mb-0">{{ $addon->name }}</h2>
                            <span class="badge {{ $addon->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $addon->is_active ? 'Active' : 'Hidden' }}</span>
                        </div>
                        <p class="small text-muted-brand mb-3">{{ $addon->description }}</p>
                        @foreach($addon->tiers as $t)
                            <div class="d-flex justify-content-between bg-light rounded-2 px-3 py-2 mb-2 small">
                                <span>{{ $t->pax_label }}</span>
                                <strong>₱{{ number_format((float) $t->price, 0) }}</strong>
                            </div>
                        @endforeach
                        <button type="button" wire:click="openAddonModal({{ $addon->id }})" class="btn btn-brand-outline btn-sm mt-2">Edit Add-on</button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Package Modal -->
    @if($showPkgModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.45);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content rounded-4 border-0">
                    <div class="modal-header">
                        <h2 class="modal-title h5">{{ $pkgId ? 'Edit Package' : 'New Grazing Package' }}</h2>
                        <button type="button" class="btn-close" wire:click="$set('showPkgModal', false)"></button>
                    </div>
                    <form wire:submit="savePackage">
                        <div class="modal-body row g-3">
                            <div class="col-md-8">
                                <label class="form-label small fw-medium">Package Name *</label>
                                <input type="text" wire:model="pkgName" class="form-control" required>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <div class="form-check mb-2">
                                    <input id="pkgActiveChk" type="checkbox" wire:model="pkgActive" class="form-check-input">
                                    <label for="pkgActiveChk" class="form-check-label small">Visible to customers</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-medium">Description</label>
                                <textarea wire:model="pkgDesc" rows="2" class="form-control"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-medium">Inclusions (comma or newline separated)</label>
                                <textarea wire:model="pkgInclusions" rows="3" class="form-control"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-medium">Upload Hero Photo (optional, JPG/PNG/WEBP)</label>
                                <input type="file" wire:model="pkgHeroUpload" class="form-control" accept="image/jpeg,image/png,image/webp">
                            </div>
                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small fw-semibold">Pax Tiers &amp; Pricing *</span>
                                    <button type="button" wire:click="addPkgTierRow" class="btn btn-brand-outline btn-sm">+ Add Tier</button>
                                </div>
                                @foreach($pkgTiers as $i => $tier)
                                    <div class="row g-2 mb-2 align-items-center">
                                        <div class="col-5"><input type="number" min="1" wire:model="pkgTiers.{{ $i }}.pax_count" class="form-control form-control-sm" placeholder="Guests (e.g., 50)"></div>
                                        <div class="col-5"><input type="number" step="0.01" wire:model="pkgTiers.{{ $i }}.price" class="form-control form-control-sm" placeholder="Price (₱)"></div>
                                        <div class="col-2 text-end">
                                            @if(count($pkgTiers) > 1)
                                                <button type="button" wire:click="removePkgTierRow({{ $i }})" class="btn btn-outline-danger btn-sm">&times;</button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-brand-outline" wire:click="$set('showPkgModal', false)">Cancel</button>
                            <button type="submit" class="btn btn-brand">Save Package</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Add-on Modal -->
    @if($showAddonModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.45);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0">
                    <div class="modal-header">
                        <h2 class="modal-title h5">{{ $addonId ? 'Edit Add-on' : 'New Add-on' }}</h2>
                        <button type="button" class="btn-close" wire:click="$set('showAddonModal', false)"></button>
                    </div>
                    <form wire:submit="saveAddon">
                        <div class="modal-body row g-3">
                            <div class="col-12"><label class="form-label small fw-medium">Add-on Name *</label><input type="text" wire:model="addonName" class="form-control" required></div>
                            <div class="col-12"><label class="form-label small fw-medium">Description</label><textarea wire:model="addonDesc" rows="2" class="form-control"></textarea></div>
                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small fw-semibold">Pricing Options</span>
                                    <button type="button" wire:click="addAddonTierRow" class="btn btn-brand-outline btn-sm">+ Add Option</button>
                                </div>
                                @foreach($addonTiers as $i => $t)
                                    <div class="row g-2 mb-2">
                                        <div class="col-7"><input type="text" wire:model="addonTiers.{{ $i }}.pax_label" class="form-control form-control-sm" placeholder="Option label"></div>
                                        <div class="col-5"><input type="number" step="0.01" wire:model="addonTiers.{{ $i }}.price" class="form-control form-control-sm" placeholder="Price"></div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-brand-outline" wire:click="$set('showAddonModal', false)">Cancel</button>
                            <button type="submit" class="btn btn-brand">Save Add-on</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Consumable Recipe Mapping Modal -->
    @if($mappingTierId)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.45);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0">
                    <div class="modal-header">
                        <h2 class="modal-title h5">Consumables &mdash; {{ $mappingTierLabel }}</h2>
                        <button type="button" class="btn-close" wire:click="$set('mappingTierId', null)"></button>
                    </div>
                    <div class="modal-body">
                        <form wire:submit="addMapping" class="row g-2 mb-3">
                            <div class="col-6">
                                <select wire:model="mapInventoryId" class="form-select form-select-sm" required>
                                    <option value="">Select ingredient...</option>
                                    @foreach($inventoryItems as $inv)
                                        <option value="{{ $inv->id }}">{{ $inv->item_name }} ({{ $inv->unit_of_measure }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-3"><input type="number" step="0.01" min="0.01" wire:model="mapRequiredQty" class="form-control form-control-sm" required></div>
                            <div class="col-3"><button type="submit" class="btn btn-brand btn-sm w-100">Add</button></div>
                        </form>
                        <div class="list-group list-group-flush small">
                            @forelse($mappings as $m)
                                <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                    <span>{{ $m->inventoryItem?->item_name }} &mdash; <strong>{{ $m->required_quantity }} {{ $m->inventoryItem?->unit_of_measure }}</strong></span>
                                    <button type="button" wire:click="deleteMapping({{ $m->id }})" class="btn btn-outline-danger btn-sm py-0">&times;</button>
                                </div>
                            @empty
                                <div class="text-muted-brand py-2">No consumables mapped to this tier yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
