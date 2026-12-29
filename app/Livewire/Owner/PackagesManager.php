<?php

namespace App\Livewire\Owner;

use App\Models\Addon;
use App\Models\InventoryItem;
use App\Models\Package;
use App\Models\PackageConsumableMapping;
use App\Models\PackageTier;
use App\Services\ShowcaseDataService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.owner', ['currentPage' => 'packages', 'ownerPageHeading' => 'Packages & Add-ons'])]
class PackagesManager extends Component
{
    use WithFileUploads;

    public string $tab = 'packages';

    // Package Modal
    public bool $showPkgModal = false;
    public ?int $pkgId = null;
    public string $pkgName = '';
    public string $pkgDesc = '';
    public string $pkgInclusions = '';
    public bool $pkgActive = true;
    /** @var array<int, array{id:?int, pax_count:int, price:string}> */
    public array $pkgTiers = [];
    public $pkgHeroUpload = null;

    // Add-on Modal
    public bool $showAddonModal = false;
    public ?int $addonId = null;
    public string $addonName = '';
    public string $addonDesc = '';
    public bool $addonActive = true;
    /** @var array<int, array{id:?int, pax_label:string, price:string}> */
    public array $addonTiers = [];

    // Recipe Mapping Modal
    public ?int $mappingTierId = null;
    public string $mappingTierLabel = '';
    public ?int $mapInventoryId = null;
    public string $mapRequiredQty = '1';

    public function openPackageModal(?int $id = null): void
    {
        $this->reset(['pkgId', 'pkgName', 'pkgDesc', 'pkgInclusions', 'pkgTiers', 'pkgHeroUpload']);
        $this->pkgActive = true;
        if ($id) {
            $pkg = Package::with('tiers')->findOrFail($id);
            $this->pkgId = $pkg->id;
            $this->pkgName = $pkg->name;
            $this->pkgDesc = (string) ($pkg->description ?? '');
            $this->pkgInclusions = (string) ($pkg->inclusions_text ?? '');
            $this->pkgActive = (bool) $pkg->is_active;
            $this->pkgTiers = $pkg->tiers->map(fn ($t) => [
                'id' => $t->id,
                'pax_count' => (int) $t->pax_count,
                'price' => (string) (float) $t->price,
            ])->all();
        } else {
            $this->pkgTiers = [
                ['id' => null, 'pax_count' => 30, 'price' => '7500'],
                ['id' => null, 'pax_count' => 50, 'price' => '11500'],
            ];
        }
        $this->showPkgModal = true;
    }

    public function addPkgTierRow(): void
    {
        $this->pkgTiers[] = ['id' => null, 'pax_count' => 100, 'price' => '18000'];
    }

    public function removePkgTierRow(int $idx): void
    {
        unset($this->pkgTiers[$idx]);
        $this->pkgTiers = array_values($this->pkgTiers);
    }

    public function savePackage(): void
    {
        $this->validate([
            'pkgName' => ['required', 'string', 'max:150'],
            'pkgTiers' => ['required', 'array', 'min:1'],
            'pkgTiers.*.pax_count' => ['required', 'integer', 'min:1'],
            'pkgTiers.*.price' => ['required', 'numeric', 'min:0'],
            'pkgHeroUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        DB::transaction(function (): void {
            $pkg = $this->pkgId
                ? Package::findOrFail($this->pkgId)
                : new Package();

            $pkg->fill([
                'name' => trim($this->pkgName),
                'description' => trim($this->pkgDesc) ?: null,
                'inclusions_text' => trim($this->pkgInclusions) ?: null,
                'is_active' => $this->pkgActive,
            ])->save();

            $keptIds = [];
            foreach ($this->pkgTiers as $t) {
                if (! empty($t['id'])) {
                    $tier = PackageTier::where('id', $t['id'])->where('package_id', $pkg->id)->first();
                    if ($tier) {
                        $tier->update([
                            'pax_count' => (int) $t['pax_count'],
                            'price' => round((float) $t['price'], 2),
                            'is_active' => true,
                        ]);
                        $keptIds[] = $tier->id;
                        continue;
                    }
                }
                $created = $pkg->tiers()->create([
                    'pax_count' => (int) $t['pax_count'],
                    'price' => round((float) $t['price'], 2),
                    'is_active' => true,
                ]);
                $keptIds[] = $created->id;
            }
            $pkg->tiers()->whereNotIn('id', $keptIds)->update(['is_active' => false]);
        });

        if ($this->pkgHeroUpload) {
            $slug = Str::slug($this->pkgName);
            $dir = public_path('assets/images/packages/' . $slug);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            foreach (glob($dir . '/hero.*') ?: [] as $old) {
                @unlink($old);
            }
            $ext = strtolower($this->pkgHeroUpload->getClientOriginalExtension() ?: 'jpg');
            file_put_contents($dir . '/hero.' . $ext, file_get_contents($this->pkgHeroUpload->getRealPath()));
        }

        $this->showPkgModal = false;
        $this->dispatch('toast', message: 'Package saved!', type: 'success');
    }

    public function openAddonModal(?int $id = null): void
    {
        $this->reset(['addonId', 'addonName', 'addonDesc', 'addonTiers']);
        $this->addonActive = true;
        if ($id) {
            $a = Addon::with('tiers')->findOrFail($id);
            $this->addonId = $a->id;
            $this->addonName = $a->name;
            $this->addonDesc = (string) ($a->description ?? '');
            $this->addonActive = (bool) $a->is_active;
            $this->addonTiers = $a->tiers->map(fn ($t) => [
                'id' => $t->id,
                'pax_label' => $t->pax_label,
                'price' => (string) (float) $t->price,
            ])->all();
        } else {
            $this->addonTiers = [['id' => null, 'pax_label' => 'Standard Setup', 'price' => '2500']];
        }
        $this->showAddonModal = true;
    }

    public function addAddonTierRow(): void
    {
        $this->addonTiers[] = ['id' => null, 'pax_label' => 'Large Setup', 'price' => '4000'];
    }

    public function saveAddon(): void
    {
        $this->validate([
            'addonName' => ['required', 'string', 'max:150'],
            'addonTiers' => ['required', 'array', 'min:1'],
            'addonTiers.*.pax_label' => ['required', 'string', 'max:80'],
            'addonTiers.*.price' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function (): void {
            $addon = $this->addonId ? Addon::findOrFail($this->addonId) : new Addon();
            $addon->fill([
                'name' => trim($this->addonName),
                'description' => trim($this->addonDesc) ?: null,
                'is_active' => $this->addonActive,
            ])->save();

            $kept = [];
            foreach ($this->addonTiers as $t) {
                if (! empty($t['id'])) {
                    $tier = $addon->tiers()->where('id', $t['id'])->first();
                    if ($tier) {
                        $tier->update(['pax_label' => trim($t['pax_label']), 'price' => round((float) $t['price'], 2), 'is_active' => true]);
                        $kept[] = $tier->id;
                        continue;
                    }
                }
                $created = $addon->tiers()->create(['pax_label' => trim($t['pax_label']), 'price' => round((float) $t['price'], 2), 'is_active' => true]);
                $kept[] = $created->id;
            }
            $addon->tiers()->whereNotIn('id', $kept)->update(['is_active' => false]);
        });

        $this->showAddonModal = false;
        $this->dispatch('toast', message: 'Add-on saved!', type: 'success');
    }

    public function openMappingModal(int $tierId): void
    {
        $tier = PackageTier::with('package')->findOrFail($tierId);
        $this->mappingTierId = $tier->id;
        $this->mappingTierLabel = ($tier->package?->name ?? 'Package') . ' — ' . $tier->pax_count . ' pax';
        $this->mapInventoryId = null;
        $this->mapRequiredQty = '1';
    }

    public function addMapping(): void
    {
        $this->validate([
            'mapInventoryId' => ['required', 'integer', 'exists:inventory_items,id'],
            'mapRequiredQty' => ['required', 'numeric', 'min:0.01'],
        ]);

        PackageConsumableMapping::updateOrCreate(
            ['package_tier_id' => $this->mappingTierId, 'inventory_item_id' => $this->mapInventoryId],
            ['required_quantity' => round((float) $this->mapRequiredQty, 2)]
        );

        $this->mapInventoryId = null;
        $this->mapRequiredQty = '1';
        $this->dispatch('toast', message: 'Consumable recipe updated.', type: 'success');
    }

    public function deleteMapping(int $mappingId): void
    {
        PackageConsumableMapping::where('id', $mappingId)->delete();
    }

    public function render()
    {
        $packages = Package::with(['tiers' => fn ($q) => $q->where('is_active', true)->orderBy('pax_count')])
            ->orderBy('id')
            ->get()
            ->map(function (Package $p, int $idx): array {
                return [
                    'model' => $p,
                    'images' => ShowcaseDataService::packageImages($p->name, $idx),
                ];
            });

        $addons = Addon::with(['tiers' => fn ($q) => $q->where('is_active', true)->orderBy('price')])->orderBy('id')->get();
        $inventoryItems = InventoryItem::where('is_active', true)->orderBy('item_name')->get();
        $mappings = $this->mappingTierId
            ? PackageConsumableMapping::with('inventoryItem')->where('package_tier_id', $this->mappingTierId)->get()
            : collect();

        return view('livewire.owner.packages-manager', [
            'packages' => $packages,
            'addons' => $addons,
            'inventoryItems' => $inventoryItems,
            'mappings' => $mappings,
        ]);
    }
}
