<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class Inventory extends Model
{
    protected $primaryKey = 'inventory_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'inventory_id',
        'inventory_name',
        'inventory_type',
        'parent_inventory_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(
            Inventory::class,
            'parent_inventory_id',
            'inventory_id'
        );
    }

    public function children(): HasMany
    {
        return $this->hasMany(
            Inventory::class,
            'parent_inventory_id',
            'inventory_id'
        );
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(
            InventoryStock::class,
            'inventory_id',
            'inventory_id'
        );
    }

    public function outgoingTransactions(): HasMany
    {
        return $this->hasMany(
            InventoryTransaction::class,
            'from_inventory_id',
            'inventory_id'
        );
    }

    public function incomingTransactions(): HasMany
    {
        return $this->hasMany(
            InventoryTransaction::class,
            'to_inventory_id',
            'inventory_id'
        );
    }
}