<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ClinicalRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClinicalRequestWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createFixture(float $stockQuantity): array
    {
        $user = User::factory()->create();
        $now = now();

        DB::table('inventories')->insert([
            'inventory_id' => 'TEST-WH-001',
            'inventory_name' => 'Regression Test Warehouse',
            'inventory_type' => 'warehouse',
            'parent_inventory_id' => null,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('inventory_items')->insert([
            'inventory_item_id' => 'TEST-ITEM-001',
            'item_name' => 'Regression Test Gloves',
            'unit_of_measure' => 'Box',
            'description' => null,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('inventory_stocks')->insert([
            'inventory_id' => 'TEST-WH-001',
            'inventory_item_id' => 'TEST-ITEM-001',
            'quantity_on_hand' => $stockQuantity,
            'quantity_reserved' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [$user, app(ClinicalRequestService::class)];
    }

    private function createSubmittedRequest(
        ClinicalRequestService $service,
        User $user,
        float $requestedQuantity
    ) {
        $request = $service->createDraft([
            'department_name' => 'Regression Test Department',
            'department_reference' => 'TEST-DEPT-001',
            'warehouse_id' => 'TEST-WH-001',
            'request_type' => 'routine',
            'clinical_reference' => 'TEST-CLINICAL-001',
            'items' => [
                [
                    'inventory_item_id' => 'TEST-ITEM-001',
                    'requested_quantity' => $requestedQuantity,
                ],
            ],
        ], $user->id);

        $service->submitForUser($request->id, $user->id);

        return $request;
    }

    public function test_full_stock_request_is_fully_fulfilled(): void
    {
        [$user, $service] = $this->createFixture(10);

        $request = $this->createSubmittedRequest($service, $user, 4);

        $service->reserveForUser($request->id, $user->id);
        $fulfilled = $service->fulfillForUser($request->id, $user->id);

        $this->assertSame('fulfilled', $fulfilled->status);

        $this->assertDatabaseHas('inventory_stocks', [
            'inventory_id' => 'TEST-WH-001',
            'inventory_item_id' => 'TEST-ITEM-001',
            'quantity_on_hand' => 6,
            'quantity_reserved' => 0,
        ]);

        $this->assertDatabaseHas('clinical_request_items', [
            'request_id' => $request->id,
            'requested_quantity' => 4,
            'reserved_quantity' => 0,
            'fulfilled_quantity' => 4,
        ]);

        $this->assertDatabaseHas('inventory_transactions', [
            'transaction_type' => 'issue',
            'inventory_item_id' => 'TEST-ITEM-001',
            'from_inventory_id' => 'TEST-WH-001',
            'quantity' => 4,
            'reference_id' => (string) $request->id,
        ]);
    }

    public function test_insufficient_stock_is_partially_fulfilled_and_duplicate_issue_is_rejected(): void
    {
        [$user, $service] = $this->createFixture(3);

        $request = $this->createSubmittedRequest($service, $user, 5);

        $reserved = $service->reserveForUser($request->id, $user->id);

        $this->assertSame('reserved', $reserved->status);

        $reservedItem = $reserved->items->first();

        $this->assertEquals(3, (float) $reservedItem->reserved_quantity);
        $this->assertEquals(2, (float) $reservedItem->shortage_quantity);

        $fulfilled = $service->fulfillForUser($request->id, $user->id);

        $this->assertSame('partially_fulfilled', $fulfilled->status);

        $fulfilledItem = $fulfilled->items->first();

        $this->assertEquals(3, (float) $fulfilledItem->fulfilled_quantity);
        $this->assertEquals(2, (float) $fulfilledItem->shortage_quantity);

        $this->assertDatabaseHas('inventory_stocks', [
            'inventory_id' => 'TEST-WH-001',
            'inventory_item_id' => 'TEST-ITEM-001',
            'quantity_on_hand' => 0,
            'quantity_reserved' => 0,
        ]);

        $this->assertDatabaseHas('inventory_transactions', [
            'transaction_type' => 'issue',
            'inventory_item_id' => 'TEST-ITEM-001',
            'from_inventory_id' => 'TEST-WH-001',
            'quantity' => 3,
            'reference_id' => (string) $request->id,
        ]);

        $transactionCount = DB::table('inventory_transactions')
            ->where('reference_id', (string) $request->id)
            ->where('transaction_type', 'issue')
            ->count();

        try {
            $service->fulfillForUser($request->id, $user->id);
            $this->fail('A duplicate fulfilment should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }

        $this->assertSame(
            $transactionCount,
            DB::table('inventory_transactions')
                ->where('reference_id', (string) $request->id)
                ->where('transaction_type', 'issue')
                ->count()
        );

        $this->assertDatabaseHas('inventory_stocks', [
            'inventory_id' => 'TEST-WH-001',
            'inventory_item_id' => 'TEST-ITEM-001',
            'quantity_on_hand' => 0,
            'quantity_reserved' => 0,
        ]);
    }
}
