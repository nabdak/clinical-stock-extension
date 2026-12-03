<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryTransaction extends Model
{
    protected $fillable = [
        'transaction_number',
        'transaction_type',
        'inventory_item_id',
        'from_inventory_id',
        'to_inventory_id',
        'quantity',
        'reference_type',
        'reference_id',
        'performed_by',
        'notes',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'occurred_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(
            InventoryItem::class,
            'inventory_item_id',
            'inventory_item_id'
        );
    }

    public function sourceInventory(): BelongsTo
    {
        return $this->belongsTo(
            Inventory::class,
            'from_inventory_id',
            'inventory_id'
        );
    }

    public function destinationInventory(): BelongsTo
    {
        return $this->belongsTo(
            Inventory::class,
            'to_inventory_id',
            'inventory_id'
        );
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}