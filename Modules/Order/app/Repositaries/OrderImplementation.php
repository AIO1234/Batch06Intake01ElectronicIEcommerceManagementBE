<?php

namespace Modules\Order\Repositaries;

use DomainException;
use Illuminate\Support\Facades\DB;
use Modules\Menu\Models\MenuItem;
use Modules\Order\Models\Order;

class OrderImplementation implements OrderInterface
{
    // Keep per-line quantity and order-total limits aligned with request validation and column sizes.
    private const MAX_QUANTITY = 20;
    private const MAX_TOTAL_CENTS = 9999999999;

    // Return newest orders first and eager-load items to avoid per-order queries.
    public function index(array $filters = [])
    {
        $query = Order::with('items');

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['table_number'])) {
            $query->where('table_number', $filters['table_number']);
        }

        return $query->orderByDesc('id')->get();
    }

    // Load the order and its item snapshots together for API responses and edit forms.
    public function show($id)
    {
        return Order::with('items')->findOrFail($id);
    }

    // Save the order header and all item rows atomically so a failed line cannot leave a partial order.
    public function place(array $data)
    {
        return DB::transaction(function () use ($data) {
            [$rows, $totalCents] = $this->buildItemRows($data['items']);

            $order = Order::create([
                'table_number' => $data['table_number'],
                'note' => $data['note'] ?? null,
                'status' => $data['status'] ?? 'Pending',
                'total_amount' => $totalCents / 100,
            ]);

            // order number like #0001 comes from the id
            $order->update(['order_number' => '#' . str_pad($order->id, 4, '0', STR_PAD_LEFT)]);

            $order->items()->createMany($rows);

            return $order->load('items');
        });
    }

    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            // Lock the order while replacing its item set to prevent concurrent edits from interleaving.
            $order = Order::query()->lockForUpdate()->findOrFail($id);
            $order->load('items');
            $existingMenuItemIds = $order->items
                ->pluck('menu_item_id')
                ->filter()
                ->map(fn ($menuItemId) => (int) $menuItemId)
                ->all();

            [$rows, $totalCents] = $this->buildItemRows($data['items'], $existingMenuItemIds);

            $order->update([
                'table_number' => $data['table_number'],
                'note' => $data['note'] ?? null,
                'status' => $data['status'] ?? $order->status,
                'total_amount' => $totalCents / 100,
            ]);

            $order->items()->delete();
            $order->items()->createMany($rows);

            return $order->load('items');
        });
    }

    // Fail explicitly for an unknown ID instead of treating a missing order as deleted.
    public function destroy($id)
    {
        $order = Order::findOrFail($id);
        $order->delete();

        return true;
    }

    /**
     * Build database rows from menu IDs or validated manual snapshots.
     *
     * Menu details are loaded from Menu rather than trusted from the client; monetary
     * arithmetic stays in cents to avoid floating-point rounding errors.
     */
    private function buildItemRows(array $items, array $existingMenuItemIds = []): array
    {
        $lines = [];
        $menuLineIndexes = [];
        $menuItemIds = [];

        foreach ($items as $line) {
            $quantity = (int) $line['quantity'];

            if ($line['type'] === 'menu') {
                $menuItemId = (int) $line['menu_item_id'];
                $menuItemIds[$menuItemId] = $menuItemId;

                // Combine repeated menu selections so the per-item quantity limit applies to their sum.
                if (array_key_exists($menuItemId, $menuLineIndexes)) {
                    $lineIndex = $menuLineIndexes[$menuItemId];
                    $lines[$lineIndex]['quantity'] += $quantity;
                    continue;
                }

                $menuLineIndexes[$menuItemId] = count($lines);
                $lines[] = [
                    'type' => 'menu',
                    'menu_item_id' => $menuItemId,
                    'quantity' => $quantity,
                ];
                continue;
            }

            $lines[] = [
                'type' => 'manual',
                'item_name' => trim($line['item_name']),
                'unit_price' => $line['unit_price'],
                'quantity' => $quantity,
            ];
        }

        $menuItems = $menuItemIds
            ? MenuItem::withTrashed()
                ->whereIn('id', array_values($menuItemIds))
                ->get()
                ->keyBy('id')
            : collect();

        $rows = [];
        $totalCents = 0;

        foreach ($lines as $line) {
            $quantity = $line['quantity'];
            if ($quantity > self::MAX_QUANTITY) {
                $itemName = $line['type'] === 'menu'
                    ? ($menuItems->get($line['menu_item_id'])?->name ?? 'menu item')
                    : $line['item_name'];
                throw new DomainException('You can order at most ' . self::MAX_QUANTITY . ' of ' . $itemName . '.');
            }

            if ($line['type'] === 'menu') {
                $menuItem = $menuItems->get($line['menu_item_id']);

                if (!$menuItem) {
                    throw new DomainException('One of the menu items no longer exists.');
                }

                $isExistingOrderItem = in_array((int) $menuItem->id, $existingMenuItemIds, true);
                // Existing lines may remain on an order after the menu item becomes unavailable.
                if (($menuItem->trashed() || !$menuItem->is_available) && !$isExistingOrderItem) {
                    throw new DomainException($menuItem->name . ' is not available to add to this order.');
                }

                $itemName = $menuItem->name;
                $unitCents = (int) round(((float) $menuItem->price) * 100);
                $menuItemId = $menuItem->id;
            } else {
                $itemName = $line['item_name'];
                $unitCents = (int) round(((float) $line['unit_price']) * 100);
                $menuItemId = null;
            }

            $lineCents = $unitCents * $quantity;
            $totalCents += $lineCents;

            // Check the accumulated cents before converting values back to decimal amounts for storage.
            if ($totalCents > self::MAX_TOTAL_CENTS) {
                throw new DomainException('The order total exceeds the maximum supported amount.');
            }

            $rows[] = [
                'menu_item_id' => $menuItemId,
                'item_name' => $itemName,
                'unit_price' => $unitCents / 100,
                'quantity' => $quantity,
                'line_total' => $lineCents / 100,
            ];
        }

        return [$rows, $totalCents];
    }
}
