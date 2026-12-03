<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    public function stores(): JsonResponse
    {
        return response()->json([
            'message' => 'Stores retrieved successfully.',
            'data' => $this->inventoryService->listStores(),
        ]);
    }

    public function createStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'inventory_id' => [
                'required', 'string', 'max:100',
                'unique:inventories,inventory_id',
            ],
            'inventory_name' => ['required', 'string', 'max:150'],
            'inventory_type' => ['required', 'string', 'max:50'],
            'parent_inventory_id' => [
                'nullable', 'string', 'max:100',
                'exists:inventories,inventory_id',
            ],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['is_active'] = $data['is_active'] ?? true;

        $store = $this->inventoryService->createStore($data);

        return response()->json([
            'message' => 'Store created successfully.',
            'data' => $store,
        ], 201);
    }

    public function items(): JsonResponse
    {
        return response()->json([
            'message' => 'Inventory items retrieved successfully.',
            'data' => $this->inventoryService->listItems(),
        ]);
    }

    public function createItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'inventory_item_id' => [
                'required', 'string', 'max:100',
                'unique:inventory_items,inventory_item_id',
            ],
            'item_name' => ['required', 'string', 'max:255'],
            'unit_of_measure' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['is_active'] = $data['is_active'] ?? true;

        $item = $this->inventoryService->createItem($data);

        return response()->json([
            'message' => 'Inventory item created successfully.',
            'data' => $item,
        ], 201);
    }

    public function balances(string $inventoryId): JsonResponse
    {
        return response()->json([
            'message' => 'Store balances retrieved successfully.',
            'data' => $this->inventoryService->getBalances($inventoryId),
        ]);
    }

    public function receive(Request $request): JsonResponse
    {
        $data = $request->validate([
            'inventory_id' => [
                'required', 'string', 'exists:inventories,inventory_id',
            ],
            'inventory_item_id' => [
                'required', 'string',
                'exists:inventory_items,inventory_item_id',
            ],
            'quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'notes' => ['nullable', 'string'],
        ]);

        $transaction = $this->inventoryService->receive(
            $data,
            (int) $request->user()->id
        );

        return response()->json([
            'message' => 'Stock received successfully.',
            'data' => $transaction,
        ], 201);
    }

    public function transfer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from_inventory_id' => [
                'required', 'string', 'exists:inventories,inventory_id',
            ],
            'to_inventory_id' => [
                'required', 'string', 'different:from_inventory_id',
                'exists:inventories,inventory_id',
            ],
            'inventory_item_id' => [
                'required', 'string',
                'exists:inventory_items,inventory_item_id',
            ],
            'quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'notes' => ['nullable', 'string'],
        ]);

        $transaction = $this->inventoryService->transfer(
            $data,
            (int) $request->user()->id
        );

        return response()->json([
            'message' => 'Stock transferred successfully.',
            'data' => $transaction,
        ], 201);
    }

    public function issue(Request $request): JsonResponse
    {
        $data = $request->validate([
            'inventory_id' => [
                'required', 'string', 'exists:inventories,inventory_id',
            ],
            'inventory_item_id' => [
                'required', 'string',
                'exists:inventory_items,inventory_item_id',
            ],
            'quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'reference_type' => ['nullable', 'string', 'max:100'],
            'reference_id' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);

        $transaction = $this->inventoryService->issue(
            $data,
            (int) $request->user()->id
        );

        return response()->json([
            'message' => 'Stock issued successfully.',
            'data' => $transaction,
        ], 201);
    }

    public function adjust(Request $request): JsonResponse
    {
        $data = $request->validate([
            'inventory_id' => [
                'required', 'string', 'exists:inventories,inventory_id',
            ],
            'inventory_item_id' => [
                'required', 'string',
                'exists:inventory_items,inventory_item_id',
            ],
            'direction' => ['required', Rule::in(['increase', 'decrease'])],
            'quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'notes' => ['required', 'string'],
        ]);

        $transaction = $this->inventoryService->adjust(
            $data,
            (int) $request->user()->id
        );

        return response()->json([
            'message' => 'Stock adjusted successfully.',
            'data' => $transaction,
        ], 201);
    }

    public function transactions(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'inventory_id' => [
                'nullable', 'string', 'exists:inventories,inventory_id',
            ],
            'inventory_item_id' => [
                'nullable', 'string',
                'exists:inventory_items,inventory_item_id',
            ],
            'transaction_type' => [
                'nullable',
                Rule::in(['receipt', 'transfer', 'issue', 'adjustment']),
            ],
        ]);

        return response()->json([
            'message' => 'Inventory transactions retrieved successfully.',
            'data' => $this->inventoryService->listTransactions($filters),
        ]);
    }
}
