<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    protected $primaryKey = 'inventory_item_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'inventory_item_id',
        'item_name',
        'unit_of_measure',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(
            InventoryStock::class,
            'inventory_item_id',
            'inventory_item_id'
        );
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(
            InventoryTransaction::class,
            'inventory_item_id',
            'inventory_item_id'
        );
    }

    public function clinicalRequestItems(): HasMany
    {
        return $this->hasMany(
            ClinicalRequestItem::class,
            'inventory_item_id',
            'inventory_item_id'
        );
    }
}