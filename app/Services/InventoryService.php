<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\InventoryStock;
use App\Models\InventoryTransaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class InventoryService
{
    public function listStores(): Collection
    {
        return Inventory::with('parent', 'children')
            ->orderBy('inventory_name')
            ->get();
    }

    public function createStore(array $data): Inventory
    {
        if (!empty($data['parent_inventory_id'])) {
            $parent = Inventory::where(
                'inventory_id',
                $data['parent_inventory_id']
            )->where('is_active', true)->first();

            if (!$parent) {
                throw ValidationException::withMessages([
                    'parent_inventory_id' => 'The selected parent store is not active or does not exist.',
                ]);
            }
        }

        return Inventory::create($data)->load('parent');
    }

    public function listItems(): Collection
    {
        return InventoryItem::where('is_active', true)
            ->orderBy('item_name')
            ->get();
    }

    public function createItem(array $data): InventoryItem
    {
        return InventoryItem::create($data);
    }

    public function getBalances(string $inventoryId): Collection
    {
        $this->requireActiveStore($inventoryId);

        return InventoryStock::with('item')
            ->where('inventory_id', $inventoryId)
            ->orderBy('inventory_item_id')
            ->get()
            ->map(function (InventoryStock $stock) {
                $stock->setAttribute(
                    'quantity_available',
                    (float) $stock->quantity_on_hand -
                    (float) $stock->quantity_reserved
                );

                return $stock;
            });
    }

    public function receive(array $data, int $userId): InventoryTransaction
    {
        return DB::transaction(function () use ($data, $userId) {
            $store = $this->lockActiveStore($data['inventory_id']);

            $item = $this->requireActiveItem(
                $data['inventory_item_id']
            );

            $stock = $this->getOrCreateLockedStock(
                $store->inventory_id,
                $item->inventory_item_id
            );

            $stock->quantity_on_hand =
                (float) $stock->quantity_on_hand +
                (float) $data['quantity'];

            $stock->save();

            return $this->recordTransaction([
                'transaction_type' => 'receipt',
                'inventory_item_id' => $item->inventory_item_id,
                'from_inventory_id' => null,
                'to_inventory_id' => $store->inventory_id,
                'quantity' => $data['quantity'],
                'performed_by' => $userId,
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    public function transfer(array $data, int $userId): InventoryTransaction
    {
        if ($data['from_inventory_id'] === $data['to_inventory_id']) {
            throw ValidationException::withMessages([
                'to_inventory_id' => 'Source and destination stores must be different.',
            ]);
        }

        return DB::transaction(function () use ($data, $userId) {
            $this->lockStores([
                $data['from_inventory_id'],
                $data['to_inventory_id'],
            ]);

            $item = $this->requireActiveItem(
                $data['inventory_item_id']
            );

            $source = $this->getOrCreateLockedStock(
                $data['from_inventory_id'],
                $item->inventory_item_id
            );

            $destination = $this->getOrCreateLockedStock(
                $data['to_inventory_id'],
                $item->inventory_item_id
            );

            $this->ensureAvailable(
                $source,
                (float) $data['quantity']
            );

            $source->quantity_on_hand =
                (float) $source->quantity_on_hand -
                (float) $data['quantity'];

            $source->save();

            $destination->quantity_on_hand =
                (float) $destination->quantity_on_hand +
                (float) $data['quantity'];

            $destination->save();

            return $this->recordTransaction([
                'transaction_type' => 'transfer',
                'inventory_item_id' => $item->inventory_item_id,
                'from_inventory_id' => $data['from_inventory_id'],
                'to_inventory_id' => $data['to_inventory_id'],
                'quantity' => $data['quantity'],
                'performed_by' => $userId,
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    public function issue(array $data, int $userId): InventoryTransaction
    {
        return DB::transaction(function () use ($data, $userId) {
            $store = $this->lockActiveStore($data['inventory_id']);

            $item = $this->requireActiveItem(
                $data['inventory_item_id']
            );

            $stock = $this->getOrCreateLockedStock(
                $store->inventory_id,
                $item->inventory_item_id
            );

            $this->ensureAvailable(
                $stock,
                (float) $data['quantity']
            );

            $stock->quantity_on_hand =
                (float) $stock->quantity_on_hand -
                (float) $data['quantity'];

            $stock->save();

            return $this->recordTransaction([
                'transaction_type' => 'issue',
                'inventory_item_id' => $item->inventory_item_id,
                'from_inventory_id' => $store->inventory_id,
                'to_inventory_id' => null,
                'quantity' => $data['quantity'],
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'performed_by' => $userId,
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    public function adjust(array $data, int $userId): InventoryTransaction
    {
        return DB::transaction(function () use ($data, $userId) {
            $store = $this->lockActiveStore($data['inventory_id']);

            $item = $this->requireActiveItem(
                $data['inventory_item_id']
            );

            $stock = $this->getOrCreateLockedStock(
                $store->inventory_id,
                $item->inventory_item_id
            );

            $quantity = (float) $data['quantity'];

            if ($data['direction'] === 'increase') {
                $stock->quantity_on_hand =
                    (float) $stock->quantity_on_hand + $quantity;

                $from = null;
                $to = $store->inventory_id;
            } else {
                $this->ensureAvailable($stock, $quantity);

                $stock->quantity_on_hand =
                    (float) $stock->quantity_on_hand - $quantity;

                $from = $store->inventory_id;
                $to = null;
            }

            $stock->save();

            return $this->recordTransaction([
                'transaction_type' => 'adjustment',
                'inventory_item_id' => $item->inventory_item_id,
                'from_inventory_id' => $from,
                'to_inventory_id' => $to,
                'quantity' => $data['quantity'],
                'performed_by' => $userId,
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    public function listTransactions(array $filters = []): Collection
    {
        return InventoryTransaction::with([
            'item',
            'sourceInventory',
            'destinationInventory',
            'performer',
        ])
            ->when(
                $filters['inventory_id'] ?? null,
                function ($query, $inventoryId) {
                    $query->where(function ($q) use ($inventoryId) {
                        $q->where('from_inventory_id', $inventoryId)
                            ->orWhere('to_inventory_id', $inventoryId);
                    });
                }
            )
            ->when(
                $filters['inventory_item_id'] ?? null,
                fn ($query, $itemId) =>
                    $query->where('inventory_item_id', $itemId)
            )
            ->when(
                $filters['transaction_type'] ?? null,
                fn ($query, $type) =>
                    $query->where('transaction_type', $type)
            )
            ->orderByDesc('occurred_at')
            ->limit(200)
            ->get();
    }

    private function requireActiveStore(string $inventoryId): Inventory
    {
        $store = Inventory::where('inventory_id', $inventoryId)
            ->where('is_active', true)
            ->first();

        if (!$store) {
            throw ValidationException::withMessages([
                'inventory_id' => 'The selected store is not active or does not exist.',
            ]);
        }

        return $store;
    }

    private function lockActiveStore(string $inventoryId): Inventory
    {
        $store = Inventory::where('inventory_id', $inventoryId)
            ->where('is_active', true)
            ->lockForUpdate()
            ->first();

        if (!$store) {
            throw ValidationException::withMessages([
                'inventory_id' => 'The selected store is not active or does not exist.',
            ]);
        }

        return $store;
    }

    private function lockStores(array $inventoryIds): void
    {
        sort($inventoryIds);

        foreach ($inventoryIds as $inventoryId) {
            $store = Inventory::where('inventory_id', $inventoryId)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (!$store) {
                throw ValidationException::withMessages([
                    'inventory_id' => "Store {$inventoryId} is not active or does not exist.",
                ]);
            }
        }
    }

    private function requireActiveItem(string $itemId): InventoryItem
    {
        $item = InventoryItem::where(
            'inventory_item_id',
            $itemId
        )->where('is_active', true)->first();

        if (!$item) {
            throw ValidationException::withMessages([
                'inventory_item_id' => 'The selected item is not active or does not exist.',
            ]);
        }

        return $item;
    }

    private function getOrCreateLockedStock(
        string $inventoryId,
        string $itemId
    ): InventoryStock {
        $stock = InventoryStock::where('inventory_id', $inventoryId)
            ->where('inventory_item_id', $itemId)
            ->lockForUpdate()
            ->first();

        if (!$stock) {
            $stock = InventoryStock::create([
                'inventory_id' => $inventoryId,
                'inventory_item_id' => $itemId,
                'quantity_on_hand' => 0,
                'quantity_reserved' => 0,
            ]);
        }

        return $stock;
    }

    private function ensureAvailable(
        InventoryStock $stock,
        float $quantity
    ): void {
        $available =
            (float) $stock->quantity_on_hand -
            (float) $stock->quantity_reserved;

        if ($quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => "Insufficient available stock. Available quantity: {$available}.",
            ]);
        }
    }

    private function recordTransaction(array $data): InventoryTransaction
    {
        return InventoryTransaction::create(array_merge($data, [
            'transaction_number' => 'TXN-' .
                now()->format('YmdHis') . '-' .
                strtoupper(Str::random(8)),
            'occurred_at' => now(),
        ]))->load([
            'item',
            'sourceInventory',
            'destinationInventory',
            'performer',
        ]);
    }
}
