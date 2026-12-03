<?php

namespace App\Integrations\ArabCare\Contracts;

interface InventoryIntegrationInterface
{
    public function getWarehouses(): array;

    public function getWarehouseBalances(string $warehouseId): array;

    public function getItem(string $itemId): array;

    public function issueStock(array $payload): array;

    public function getIssueStatus(string $issueReference): array;
}