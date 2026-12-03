<?php

namespace App\Integrations\ArabCare;

use App\Integrations\ArabCare\Contracts\InventoryIntegrationInterface;

class MockInventoryAdapter implements InventoryIntegrationInterface
{
    public function getWarehouses(): array
    {
        return [
            [
                'id' => 'WH-MAIN-001',
                'name' => 'Main Medical Warehouse',
                'type' => 'main',
                'parent_id' => null,
            ],
            [
                'id' => 'WH-CLINIC-001',
                'name' => 'Clinic Warehouse',
                'type' => 'sub',
                'parent_id' => 'WH-MAIN-001',
            ],
        ];
    }

    public function getWarehouseBalances(string $warehouseId): array
    {
        $balances = [
            'WH-MAIN-001' => [
                ['item_id' => 'ITEM-001', 'quantity' => 500],
                ['item_id' => 'ITEM-002', 'quantity' => 200],
            ],
            'WH-CLINIC-001' => [
                ['item_id' => 'ITEM-001', 'quantity' => 35],
                ['item_id' => 'ITEM-002', 'quantity' => 12],
            ],
        ];

        return $balances[$warehouseId] ?? [];
    }

    public function getItem(string $itemId): array
    {
        $items = [
            'ITEM-001' => [
                'id' => 'ITEM-001',
                'name' => 'Sterile Gloves',
                'unit' => 'Box',
            ],
            'ITEM-002' => [
                'id' => 'ITEM-002',
                'name' => 'Surgical Masks',
                'unit' => 'Box',
            ],
        ];

        return $items[$itemId] ?? [];
    }

    public function issueStock(array $payload): array
    {
        return [
            'success' => true,
            'status' => 'accepted_for_simulation',
            'reference' => 'MOCK-ISSUE-001',
            'message' => 'Simulated only. No real inventory was changed.',
            'payload' => $payload,
        ];
    }

    public function getIssueStatus(string $issueReference): array
    {
        return [
            'reference' => $issueReference,
            'status' => 'simulated',
            'confirmed' => false,
        ];
    }
}