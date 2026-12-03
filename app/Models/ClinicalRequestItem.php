<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
//use Illuminate\Database\Eloquent\Factories\HasFactory;

class ClinicalRequestItem extends Model
{
    use HasFactory;

    protected $table = 'clinical_request_items';

    protected $appends = [
	    'shortage_quantity',
	];

    protected $fillable = [
        'request_id',
        'inventory_item_id',
        'item_name',
        'unit_of_measure',
        'requested_quantity',
        'line_notes',
    ];

    //protected $casts = [
    //    'requested_quantity' => 'decimal:3',
    //];
	protected $casts = [
		'requested_quantity' => 'decimal:3',
		'reserved_quantity' => 'decimal:3',
		'fulfilled_quantity' => 'decimal:3',
	];

    /**
     * The clinical request to which this item belongs.
     */
    public function clinicalRequest(): BelongsTo
    {
        return $this->belongsTo(
            ClinicalRequest::class,
            'request_id',
            'id'
        );
    }

    /**
     * The inventory item associated with this request line.
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(
            InventoryItem::class,
            'inventory_item_id',
            'inventory_item_id'
        );
    }

/**
 * Quantity still unavailable after reservation or fulfillment.
 */
public function getShortageQuantityAttribute(): string
{
    $request = $this->clinicalRequest;

    if (
        !$request ||
        !in_array($request->status, [
            'reserved',
            'fulfilled',
            'partially_fulfilled',
        ], true)
    ) {
        return '0.000';
    }

    $accountedFor =
        (float) $this->reserved_quantity +
        (float) $this->fulfilled_quantity;

    $shortage = max(
        0,
        round((float) $this->requested_quantity - $accountedFor, 3)
    );

    return number_format($shortage, 3, '.', '');
}

}
