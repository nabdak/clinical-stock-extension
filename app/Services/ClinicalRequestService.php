<?php

namespace App\Services;

use App\Models\ClinicalRequest;
use App\Models\InventoryItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ClinicalRequestService
{
    /**
     * Create a draft clinical request.
     */
    public function createDraft(array $data, int $userId): ClinicalRequest
    {
        return DB::transaction(function () use ($data, $userId) {

            // Retrieve the submitted product identifiers.
            $items = $data['items'];

            $itemIds = collect($items)
                ->pluck('inventory_item_id')
                ->unique()
                ->values();

            // Retrieve authoritative product information.
            $catalogueItems = InventoryItem::query()
                ->whereIn('inventory_item_id', $itemIds)
                ->where('is_active', true)
                ->get()
                ->keyBy('inventory_item_id');

            // Protect against products becoming inactive or unavailable
            // between request validation and creation.
            if ($catalogueItems->count() !== $itemIds->count()) {
                throw ValidationException::withMessages([
                    'items' => 'One or more selected products are unavailable.',
                ]);
            }

            // Confirm that the selected warehouse is still active.
            $warehouseIsActive = DB::table('inventories')
                ->where('inventory_id', $data['warehouse_id'])
                ->where('is_active', true)
                ->exists();

            if (!$warehouseIsActive) {
                throw ValidationException::withMessages([
                    'warehouse_id' => 'The selected warehouse is unavailable.',
                ]);
            }

            // Build the request header.
            $header = Arr::only($data, [
                'department_name',
                'department_reference',
                'warehouse_id',
                'request_type',
                'clinical_reference',
                'clinical_notes',
                'required_at',
            ]);

            $header['request_number'] =
                'CR-' . now()->format('Ymd') . '-' .
                Str::upper((string) Str::ulid());

            $header['status'] = 'draft';
            $header['requested_by'] = $userId;

            $clinicalRequest = ClinicalRequest::create($header);

            // Build request lines using catalogue-controlled
            // product names and units of measure.
            $requestItems = collect($items)->map(function ($line) use (
                $catalogueItems
            ) {
                $product = $catalogueItems->get(
                    $line['inventory_item_id']
                );

                return [
                    'inventory_item_id' => $product->inventory_item_id,
                    'item_name' => $product->item_name,
                    'unit_of_measure' => $product->unit_of_measure,
                    'requested_quantity' => $line['requested_quantity'],
                    'line_notes' => $line['line_notes'] ?? null,
                ];
            })->all();

            $clinicalRequest->items()->createMany($requestItems);

            return $clinicalRequest->load([
                'inventory',
                'items.item',
                'requester',
            ]);
        });
    }

    /**
     * List requests belonging to the authenticated user.
     */
    public function listForUser(int $userId): LengthAwarePaginator
    {
        return ClinicalRequest::query()
            ->where('requested_by', $userId)
            ->with([
				'inventory',
				'items.item',
				'requester',
				'submitter',
			])
						->latest()
            ->paginate(15);
    }

    /**
     * Find one request belonging to the authenticated user.
     */
    public function findForUser(
        int $requestId,
        int $userId
    ): ?ClinicalRequest {
        return ClinicalRequest::query()
            ->where('requested_by', $userId)
            ->with([
                'inventory',
                'items.item',
                'requester',
				'submitter',
            ])
            ->find($requestId);
    }

    /**
     * Submit a draft clinical request.
     */
    public function submitForUser(
        int $requestId,
        int $userId
    ): ?ClinicalRequest {
        return DB::transaction(function () use ($requestId, $userId) {

            // Lock the record to prevent concurrent submissions.
            $clinicalRequest = ClinicalRequest::query()
                ->where('requested_by', $userId)
                ->lockForUpdate()
                ->find($requestId);

            // Do not reveal requests belonging to other users.
            if (!$clinicalRequest) {
                return null;
            }

            // Only draft requests can be submitted.
            if ($clinicalRequest->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft requests can be submitted.',
                ]);
            }

            // Record the submission.
            $clinicalRequest->status = 'submitted';
            $clinicalRequest->submitted_by = $userId;
            $clinicalRequest->submitted_at = now();

            $clinicalRequest->save();

            return $clinicalRequest->load([
                'inventory',
                'items.item',
                'requester',
                'submitter',
            ]);
        });
    }


    /**
     * Reserve all requested items from the selected warehouse.
     *
     * Reservation does not reduce physical stock.
     * It increases quantity_reserved atomically.
     */
    // public function reserveForUser(
    //     int $requestId,
    //     int $userId
    // ): ?ClinicalRequest {
    //     return DB::transaction(function () use ($requestId, $userId) {

    //         $request = ClinicalRequest::query()
    //             ->where('requested_by', $userId)
    //             ->lockForUpdate()
    //             ->find($requestId);

	// 		// $request = ClinicalRequest::query()
	// 		// 	->lockForUpdate()
	// 		// 	->find($requestId);

    //         if (!$request) {
    //             return null;
    //         }

    //         if ($request->status !== 'submitted') {
    //             throw ValidationException::withMessages([
    //                 'status' => 'Only submitted requests can reserve stock.',
    //             ]);
    //         }

    //         $lines = $request->items()
    //             ->orderBy('inventory_item_id')
    //             ->get();

    //         $stocks = DB::table('inventory_stocks')
    //             ->where('inventory_id', $request->warehouse_id)
    //             ->whereIn('inventory_item_id', $lines->pluck('inventory_item_id'))
    //             ->orderBy('inventory_item_id')
    //             ->lockForUpdate()
    //             ->get()
    //             ->keyBy('inventory_item_id');

    //         // Verify every requested product has a stock record
    //         // and sufficient available quantity BEFORE changing anything.
    //         foreach ($lines as $line) {

    //             $stock = $stocks->get($line->inventory_item_id);

    //             if (!$stock) {
    //                 throw ValidationException::withMessages([
    //                     'items' => "No stock record exists for {$line->item_name} in the selected warehouse.",
    //                 ]);
    //             }

    //             $available = round(
    //                 (float) $stock->quantity_on_hand -
    //                 (float) $stock->quantity_reserved,
    //                 3
    //             );

    //             $required = (float) $line->requested_quantity;

    //             if ($available < $required) {
    //                 throw ValidationException::withMessages([
    //                     'items' => "Insufficient available stock for {$line->item_name}. Available: {$available}; requested: {$required}.",
    //                 ]);
    //             }
    //         }

    //         // All lines passed validation. Reserve them together.
    //         foreach ($lines as $line) {

    //             $quantity = (float) $line->requested_quantity;

    //             DB::table('inventory_stocks')
    //                 ->where('id', $stocks->get(
    //                     $line->inventory_item_id
    //                 )->id)
    //                 ->increment('quantity_reserved', $quantity);

    //             DB::table('clinical_request_items')
    //                 ->where('id', $line->id)
    //                 ->update([
    //                     'reserved_quantity' => $quantity,
    //                     'updated_at' => now(),
    //                 ]);
    //         }

    //         $request->status = 'reserved';
    //         $request->reserved_at = now();
    //         $request->save();

    //         return $request->load([
    //             'inventory',
    //             'items.item',
    //             'requester',
    //             'submitter',
    //         ]);
    //     }, 3);
    // }


/**
 * Reserve whatever quantity is available for each requested item.
 *
 * Insufficient stock does not reject the entire request.
 * Physical stock is not reduced during reservation.
 */
public function reserveForUser(
        int $requestId,
        int $userId
    ): ?ClinicalRequest {
        return DB::transaction(function () use ($requestId, $userId) {

            $request = ClinicalRequest::query()
                ->where('requested_by', $userId)
                ->lockForUpdate()
                ->find($requestId);

            if (!$request) {
                return null;
            }

            if ($request->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'status' => 'Only submitted requests can reserve stock.',
                ]);
            }

            $lines = $request->items()
                ->orderBy('inventory_item_id')
                ->get();

            $stocks = DB::table('inventory_stocks')
                ->where('inventory_id', $request->warehouse_id)
                ->whereIn('inventory_item_id', $lines->pluck('inventory_item_id'))
                ->orderBy('inventory_item_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('inventory_item_id');

            foreach ($lines as $line) {
                $stock = $stocks->get($line->inventory_item_id);

                $available = $stock
                    ? max(0, round(
                        (float) $stock->quantity_on_hand -
                        (float) $stock->quantity_reserved,
                        3
                    ))
                    : 0;

                $required = (float) $line->requested_quantity;

                // Reserve the available amount, up to the requested amount.
                $quantityToReserve = min($required, $available);

                if ($quantityToReserve > 0 && $stock) {
                    DB::table('inventory_stocks')
                        ->where('id', $stock->id)
                        ->increment('quantity_reserved', $quantityToReserve);
                }

                DB::table('clinical_request_items')
                    ->where('id', $line->id)
                    ->update([
                        'reserved_quantity' => $quantityToReserve,
                        'updated_at' => now(),
                    ]);
            }

            $request->status = 'reserved';
            $request->reserved_at = now();
            $request->save();

            return $request->load([
                'inventory',
                'items.item',
                'requester',
                'submitter',
            ]);
        }, 3);
    }


    /**
     * Fulfil a completely reserved clinical request.
     *
     * Physical stock decreases only at fulfilment.
     * Each issue is recorded in inventory_transactions.
     */
    // public function fulfillForUser(
    //     int $requestId,
    //     int $userId
    // ): ?ClinicalRequest {
    //     return DB::transaction(function () use ($requestId, $userId) {

    //         $request = ClinicalRequest::query()
    //             ->where('requested_by', $userId)
    //             ->lockForUpdate()
    //             ->find($requestId);

	// 		// $request = ClinicalRequest::query()
	// 		// 	->lockForUpdate()
	// 		// 	->find($requestId);

    //         if (!$request) {
    //             return null;
    //         }

    //         if ($request->status !== 'reserved') {
    //             throw ValidationException::withMessages([
    //                 'status' => 'Only reserved requests can be fulfilled.',
    //             ]);
    //         }

    //         $lines = $request->items()
    //             ->orderBy('inventory_item_id')
    //             ->get();

    //         $stocks = DB::table('inventory_stocks')
    //             ->where('inventory_id', $request->warehouse_id)
    //             ->whereIn('inventory_item_id', $lines->pluck('inventory_item_id'))
    //             ->orderBy('inventory_item_id')
    //             ->lockForUpdate()
    //             ->get()
    //             ->keyBy('inventory_item_id');

    //         // Verify all reservations before deducting anything.
    //         foreach ($lines as $line) {

    //             $stock = $stocks->get($line->inventory_item_id);

    //             if (!$stock) {
    //                 throw ValidationException::withMessages([
    //                     'items' => "Stock record missing for {$line->item_name}.",
    //                 ]);
    //             }

    //             $required = (float) $line->requested_quantity;

    //             if (
    //                 (float) $line->reserved_quantity < $required ||
    //                 (float) $stock->quantity_reserved < $required ||
    //                 (float) $stock->quantity_on_hand < $required
    //             ) {
    //                 throw ValidationException::withMessages([
    //                     'items' => "The reserved stock for {$line->item_name} is insufficient for fulfilment.",
    //                 ]);
    //             }
    //         }

    //         // All lines passed. Deduct physical stock and release reservations.
    //         foreach ($lines as $line) {

    //             $quantity = (float) $line->requested_quantity;

    //             $stockId = $stocks->get(
    //                 $line->inventory_item_id
    //             )->id;

    //             DB::table('inventory_stocks')
    //                 ->where('id', $stockId)
    //                 ->decrement('quantity_on_hand', $quantity);

    //             DB::table('inventory_stocks')
    //                 ->where('id', $stockId)
    //                 ->decrement('quantity_reserved', $quantity);

    //             DB::table('clinical_request_items')
    //                 ->where('id', $line->id)
    //                 ->update([
    //                     'reserved_quantity' => 0,
    //                     'fulfilled_quantity' => $quantity,
    //                     'updated_at' => now(),
    //                 ]);

    //             // Physical stock issue: record the movement.
    //             DB::table('inventory_transactions')->insert([
    //                 'transaction_number' =>
    //                     'ISS-' . strtoupper((string) Str::ulid()),

    //                 'transaction_type' => 'issue',

    //                 'inventory_item_id' => $line->inventory_item_id,

    //                 'from_inventory_id' => $request->warehouse_id,

    //                 'to_inventory_id' => null,

    //                 'quantity' => $quantity,

    //                 'reference_type' => ClinicalRequest::class,

    //                 'reference_id' => $request->id,

    //                 'performed_by' => $userId,

    //                 'notes' => 'Clinical request fulfilment: ' .
    //                     $request->request_number,

    //                 'occurred_at' => now(),

    //                 'created_at' => now(),

    //                 'updated_at' => now(),
    //             ]);
    //         }

    //         $request->status = 'fulfilled';
    //         $request->fulfilled_at = now();
    //         $request->save();

    //         return $request->load([
    //             'inventory',
    //             'items.item',
    //             'requester',
    //             'submitter',
    //         ]);
    //     }, 3);
    // }


/**
 * Fulfil the quantities reserved for a clinical request.
 *
 * Only physically reserved quantities are issued.
 * Any unfulfilled quantity remains outstanding.
 */
public function fulfillForUser(
        int $requestId,
        int $userId
    ): ?ClinicalRequest {
        return DB::transaction(function () use ($requestId, $userId) {

            $request = ClinicalRequest::query()
                ->where('requested_by', $userId)
                ->lockForUpdate()
                ->find($requestId);

            if (!$request) {
                return null;
            }

            if ($request->status !== 'reserved') {
                throw ValidationException::withMessages([
                    'status' => 'Only reserved requests can be fulfilled.',
                ]);
            }

            $lines = $request->items()
                ->orderBy('inventory_item_id')
                ->get();

            $stocks = DB::table('inventory_stocks')
                ->where('inventory_id', $request->warehouse_id)
                ->whereIn('inventory_item_id', $lines->pluck('inventory_item_id'))
                ->orderBy('inventory_item_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('inventory_item_id');

            // Validate all positive reservations before making deductions.
            foreach ($lines as $line) {
                $quantity = (float) $line->reserved_quantity;

                if ($quantity <= 0) {
                    continue;
                }

                $stock = $stocks->get($line->inventory_item_id);

                if (
                    !$stock ||
                    (float) $stock->quantity_reserved < $quantity ||
                    (float) $stock->quantity_on_hand < $quantity
                ) {
                    throw ValidationException::withMessages([
                        'items' => "The reserved stock for {$line->item_name} is insufficient for fulfilment.",
                    ]);
                }
            }

            foreach ($lines as $line) {
                $quantity = (float) $line->reserved_quantity;

                if ($quantity <= 0) {
                    continue;
                }

                $stockId = $stocks->get(
                    $line->inventory_item_id
                )->id;

                DB::table('inventory_stocks')
                    ->where('id', $stockId)
                    ->decrement('quantity_on_hand', $quantity);

                DB::table('inventory_stocks')
                    ->where('id', $stockId)
                    ->decrement('quantity_reserved', $quantity);

                DB::table('clinical_request_items')
                    ->where('id', $line->id)
                    ->update([
                        'reserved_quantity' => 0,
                        'fulfilled_quantity' => $quantity,
                        'updated_at' => now(),
                    ]);

                DB::table('inventory_transactions')->insert([
                    'transaction_number' =>
                        'ISS-' . strtoupper((string) Str::ulid()),
                    'transaction_type' => 'issue',
                    'inventory_item_id' => $line->inventory_item_id,
                    'from_inventory_id' => $request->warehouse_id,
                    'to_inventory_id' => null,
                    'quantity' => $quantity,
                    'reference_type' => ClinicalRequest::class,
                    'reference_id' => $request->id,
                    'performed_by' => $userId,
                    'notes' => 'Clinical request fulfilment: ' .
                        $request->request_number,
                    'occurred_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Determine whether every requested quantity was supplied.
            $request->refresh();
            $allItemsFulfilled = $request->items()
                ->get()
                ->every(function ($line) {
                    return (float) $line->fulfilled_quantity >=
                        (float) $line->requested_quantity;
                });

            $request->status = $allItemsFulfilled
                ? 'fulfilled'
                : 'partially_fulfilled';

            $request->fulfilled_at = now();
            $request->save();

            return $request->load([
                'inventory',
                'items.item',
                'requester',
                'submitter',
            ]);
        }, 3);
    }


}