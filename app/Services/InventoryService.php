<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\InventoryItem;
use App\Models\InventoryLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class InventoryService
{
    public function __construct(private readonly BookingService $bookingService) {}

    public function adjustStock(
        InventoryItem $item,
        string $changeType,
        float $quantity,
        ?string $remarks,
        ?int $userId
    ): InventoryItem {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Adjustment quantity must be greater than zero.');
        }

        $delta = match ($changeType) {
            'Stock_In' => round($quantity, 2),
            'Manual_Usage', 'Spoilage_Adjustment' => -round($quantity, 2),
            default => throw new InvalidArgumentException('Invalid stock change type.'),
        };

        return DB::transaction(function () use ($item, $changeType, $delta, $remarks, $userId): InventoryItem {
            /** @var InventoryItem $locked */
            $locked = InventoryItem::lockForUpdate()->findOrFail($item->id);
            $newStock = round((float) $locked->current_stock + $delta, 2);
            if ($newStock < 0) {
                throw new RuntimeException("Insufficient stock for {$locked->item_name}. Current stock: {$locked->current_stock} {$locked->unit_of_measure}.");
            }

            $locked->current_stock = $newStock;
            $locked->save();

            InventoryLog::create([
                'inventory_item_id' => $locked->id,
                'change_type' => $changeType,
                'quantity_change' => $delta,
                'resulting_stock' => $newStock,
                'user_id' => $userId,
                'remarks' => $remarks !== null && trim($remarks) !== '' ? trim($remarks) : null,
            ]);

            return $locked;
        });
    }

    /**
     * Forecast upcoming confirmed events in [daysFrom..daysTo] and identify consumable shortages.
     */
    public function checkReadiness(int $daysFrom = 3, int $daysTo = 7): array
    {
        $today = Carbon::today(config('app.timezone', 'Asia/Manila'));
        $start = $today->copy()->addDays(max(0, $daysFrom))->toDateString();
        $end = $today->copy()->addDays(max($daysFrom, $daysTo))->toDateString();

        $events = Booking::with(['customer', 'items'])
            ->where('status', 'Confirmed')
            ->whereBetween('event_date', [$start, $end])
            ->orderBy('event_date')
            ->get();

        $requiredByItem = [];
        foreach ($events as $event) {
            foreach ($this->bookingService->calculateConsumableRequirements($event) as $req) {
                $id = $req['inventory_item_id'];
                if (! isset($requiredByItem[$id])) {
                    $requiredByItem[$id] = $req;
                } else {
                    $requiredByItem[$id]['required_qty'] = round($requiredByItem[$id]['required_qty'] + $req['required_qty'], 2);
                }
            }
        }

        $shortages = [];
        foreach ($requiredByItem as &$entry) {
            $entry['deficit'] = max(0.0, round($entry['required_qty'] - $entry['current_stock'], 2));
            if ($entry['deficit'] > 0) {
                $shortages[] = $entry;
            }
        }

        return [
            'events' => $events,
            'required_totals' => array_values($requiredByItem),
            'shortages' => $shortages,
        ];
    }

    public function runDailyReadinessAlerts(int $daysFrom = 3, int $daysTo = 7): array
    {
        $readiness = $this->checkReadiness($daysFrom, $daysTo);
        $shortageAlerts = 0;

        foreach ($readiness['shortages'] as $s) {
            $exists = AppNotification::query()
                ->where('notification_type', 'Upcoming_Shortage')
                ->where('related_inventory_item_id', $s['inventory_item_id'])
                ->where('is_read', false)
                ->exists();

            if (! $exists) {
                AppNotification::create([
                    'notification_type' => 'Upcoming_Shortage',
                    'title' => "Upcoming Event Shortage: {$s['item_name']}",
                    'message' => "Events in the next {$daysFrom}-{$daysTo} days need {$s['required_qty']} {$s['unit_of_measure']} of {$s['item_name']}, but only {$s['current_stock']} is in stock (deficit: {$s['deficit']}).",
                    'related_inventory_item_id' => $s['inventory_item_id'],
                ]);
                $shortageAlerts++;
            }
        }

        $lowStockAlerts = 0;
        $lowItems = InventoryItem::where('is_active', true)
            ->whereColumn('current_stock', '<=', 'reorder_threshold')
            ->get();

        foreach ($lowItems as $item) {
            $exists = AppNotification::query()
                ->where('notification_type', 'Low_Stock_Restock')
                ->where('related_inventory_item_id', $item->id)
                ->where('is_read', false)
                ->exists();
            if (! $exists) {
                AppNotification::create([
                    'notification_type' => 'Low_Stock_Restock',
                    'title' => "Low Stock Alert: {$item->item_name}",
                    'message' => "{$item->item_name} is at {$item->current_stock} {$item->unit_of_measure} (reorder threshold: {$item->reorder_threshold}).",
                    'related_inventory_item_id' => $item->id,
                ]);
                $lowStockAlerts++;
            }
        }

        return [
            'shortage_alerts_created' => $shortageAlerts,
            'low_stock_alerts_created' => $lowStockAlerts,
        ];
    }
}
