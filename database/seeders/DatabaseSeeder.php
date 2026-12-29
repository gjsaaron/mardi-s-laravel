<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\AddonTier;
use App\Models\InventoryItem;
use App\Models\LoyaltyProgramSetting;
use App\Models\Package;
use App\Models\PackageConsumableMapping;
use App\Models\PackageTier;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Single Owner Account (Password: Admin@2026 — change in Owner Settings before production launch!)
        User::updateOrCreate(
            ['email' => 'admin@mardisbites.com'],
            [
                'name' => 'Mardi Owner',
                'password' => Hash::make('Admin@2026'),
                'email_verified_at' => now(),
            ]
        );

        // 2. Packages & 24 Pax Tiers
        $packagesData = [
            ['name' => 'Set A', 'description' => 'Classic Savory & Cheese Grazing Spread', 'inclusions_text' => 'Assorted cold cuts, artisan cheeses, crackers, seasonal fruits, dips, and styling props', 'sort_order' => 1, 'tiers' => [50 => 9500, 100 => 17500, 150 => 25000, 200 => 32000]],
            ['name' => 'Set B', 'description' => 'Signature Deli & Pastry Grazing Spread', 'inclusions_text' => 'Premium cold cuts, triple-cheese selection, mini croissants, sandwiches, fruits, nuts, and dips', 'sort_order' => 2, 'tiers' => [50 => 11500, 100 => 21000, 150 => 30000, 200 => 38500]],
            ['name' => 'Set C', 'description' => 'Grand Celebration Grazing Feast', 'inclusions_text' => 'Full artisan charcuterie, gourmet sliders, pasta cups, pastries, fresh fruits, cheeses, and floral styling', 'sort_order' => 3, 'tiers' => [50 => 14000, 100 => 26000, 150 => 37000, 200 => 47500]],
            ['name' => 'Street Foods', 'description' => 'Filipino Street Food Grazing Cart', 'inclusions_text' => 'Kwek-kwek, fishballs, kikiam, squidballs, cheese sticks, mini turon, and signature sweet-spicy sauces', 'sort_order' => 4, 'tiers' => [50 => 8500, 100 => 15500, 150 => 22000, 200 => 28000]],
            ['name' => 'Kakanin Grazing', 'description' => 'Traditional Filipino Kakanin Spread', 'inclusions_text' => 'Assorted kutsinta, sapin-sapin, biko, pichi-pichi, palitaw, puto, and toasted coconut toppings', 'sort_order' => 5, 'tiers' => [50 => 9000, 100 => 16500, 150 => 23500, 200 => 30000]],
            ['name' => 'Charcuterie Board Set', 'description' => 'Artisan Charcuterie & Wine-Pairing Board', 'inclusions_text' => 'Imported cured meats, aged cheeses, olives, dried figs, honey, sourdough crostini, and grapes', 'sort_order' => 6, 'tiers' => [50 => 12500, 100 => 23000, 150 => 32500, 200 => 42000]],
        ];

        $packageModels = [];
        foreach ($packagesData as $pkgData) {
            $pkg = Package::updateOrCreate(
                ['name' => $pkgData['name']],
                [
                    'description' => $pkgData['description'],
                    'inclusions_text' => $pkgData['inclusions_text'],
                    'is_active' => true,
                    'sort_order' => $pkgData['sort_order'],
                ]
            );
            $packageModels[$pkg->name] = $pkg;

            foreach ($pkgData['tiers'] as $pax => $price) {
                PackageTier::updateOrCreate(
                    ['package_id' => $pkg->id, 'pax_count' => $pax],
                    ['price' => $price, 'is_active' => true]
                );
            }
        }

        // 3. Optional Add-ons & Tiers
        $addonsData = [
            [
                'name' => 'Donut Wall',
                'description' => 'Custom wooden donut wall display stocked with assorted glazed and filled donuts',
                'sort_order' => 1,
                'tiers' => ['50-70 pax' => 3500, '80-100 pax' => 4800, '100-120 pax' => 6000],
            ],
            [
                'name' => 'Audio Guestbook',
                'description' => 'Vintage rotary phone audio guestbook with unlimited voice messages for your guests',
                'sort_order' => 2,
                'tiers' => ['Standard Event Rental' => 3000],
            ],
        ];

        foreach ($addonsData as $adData) {
            $addon = Addon::updateOrCreate(
                ['name' => $adData['name']],
                [
                    'description' => $adData['description'],
                    'is_active' => true,
                    'sort_order' => $adData['sort_order'],
                ]
            );

            foreach ($adData['tiers'] as $label => $price) {
                AddonTier::updateOrCreate(
                    ['addon_id' => $addon->id, 'pax_label' => $label],
                    ['price' => $price, 'is_active' => true]
                );
            }
        }

        // 4. Starter Consumable Inventory
        $itemsData = [
            ['Paper Plates (6-inch)', 'Tableware', 'pcs', 2000, 400, 2.50],
            ['Cocktail Napkins', 'Tableware', 'pcs', 3000, 500, 0.80],
            ['Bamboo Skewers (6-inch)', 'Utensils', 'pcs', 2500, 500, 0.60],
            ['Mini Tasting Cups (3oz)', 'Packaging', 'pcs', 1500, 300, 2.20],
            ['Kraft Boat Trays', 'Packaging', 'pcs', 1200, 250, 3.00],
            ['Parchment Grazing Roll', 'Styling', 'meters', 120, 25, 18.00],
            ['Mini Wooden Forks', 'Utensils', 'pcs', 2000, 400, 1.50],
            ['Sauce Dipping Cups (1oz)', 'Packaging', 'pcs', 1500, 300, 1.40],
            ['Disposable Serving Gloves', 'Hygiene', 'pairs', 300, 60, 4.00],
            ['Donut Wall Wax Papers', 'Packaging', 'pcs', 800, 150, 1.10],
            ['Wet Wipes Sachets', 'Hygiene', 'pcs', 1200, 250, 1.80],
            ['Toothpick Flags', 'Styling', 'pcs', 1500, 300, 0.50],
        ];

        $inventoryByName = [];
        foreach ($itemsData as [$name, $cat, $unit, $stock, $reorder, $cost]) {
            $inventoryByName[$name] = InventoryItem::firstOrCreate(
                ['item_name' => $name],
                [
                    'category' => $cat,
                    'unit_of_measure' => $unit,
                    'current_stock' => $stock,
                    'reorder_threshold' => $reorder,
                    'unit_cost' => $cost,
                    'is_active' => true,
                ]
            );
        }

        // 5. Consumable Mappings for Package Tiers
        foreach (PackageTier::with('package')->get() as $tier) {
            $pkgName = $tier->package?->name ?? '';
            $pax = $tier->pax_count;
            $reqs = [
                'Paper Plates (6-inch)' => $pax * 1.20,
                'Cocktail Napkins' => $pax * 2.00,
                'Parchment Grazing Roll' => max(5.00, round($pax * 0.10, 2)),
                'Disposable Serving Gloves' => max(4.00, round($pax * 0.04, 2)),
            ];
            if (in_array($pkgName, ['Set A', 'Set B', 'Set C', 'Charcuterie Board Set'], true)) {
                $reqs['Mini Wooden Forks'] = $pax * 1.10;
                $reqs['Bamboo Skewers (6-inch)'] = $pax * 1.50;
                $reqs['Toothpick Flags'] = $pax * 0.50;
            } elseif ($pkgName === 'Street Foods') {
                $reqs['Kraft Boat Trays'] = $pax * 1.00;
                $reqs['Bamboo Skewers (6-inch)'] = $pax * 1.50;
                $reqs['Sauce Dipping Cups (1oz)'] = $pax * 1.20;
                $reqs['Wet Wipes Sachets'] = $pax * 1.00;
            } elseif ($pkgName === 'Kakanin Grazing') {
                $reqs['Mini Tasting Cups (3oz)'] = $pax * 1.00;
                $reqs['Mini Wooden Forks'] = $pax * 1.10;
                $reqs['Wet Wipes Sachets'] = $pax * 1.00;
            }

            foreach ($reqs as $itemName => $qty) {
                if (! isset($inventoryByName[$itemName])) {
                    continue;
                }
                PackageConsumableMapping::updateOrCreate(
                    [
                        'package_tier_id' => $tier->id,
                        'addon_tier_id' => null,
                        'inventory_item_id' => $inventoryByName[$itemName]->id,
                    ],
                    ['required_quantity' => $qty]
                );
            }
        }

        // Donut Wall add-on mappings
        $donutAddon = Addon::where('name', 'Donut Wall')->first();
        if ($donutAddon) {
            foreach ($donutAddon->tiers as $aTier) {
                $qty = match ($aTier->pax_label) {
                    '80-100 pax' => 100.00,
                    '100-120 pax' => 120.00,
                    default => 70.00,
                };
                foreach (['Donut Wall Wax Papers', 'Cocktail Napkins'] as $itemName) {
                    if (! isset($inventoryByName[$itemName])) {
                        continue;
                    }
                    PackageConsumableMapping::updateOrCreate(
                        [
                            'package_tier_id' => null,
                            'addon_tier_id' => $aTier->id,
                            'inventory_item_id' => $inventoryByName[$itemName]->id,
                        ],
                        ['required_quantity' => $qty]
                    );
                }
            }
        }

        // 6. Singleton Site Settings & Loyalty Program Rules
        SiteSetting::firstOrCreate(['id' => 1], SiteSetting::defaults());
        LoyaltyProgramSetting::firstOrCreate(['id' => 1], LoyaltyProgramSetting::defaults());
    }
}
