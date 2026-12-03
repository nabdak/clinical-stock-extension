<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClinicalRequest extends Model
{
    protected $fillable = [
		'request_number',
		'department_name',
		'department_reference',
		'warehouse_id',
		'request_type',
		'clinical_reference',
		'clinical_notes',
		'status',
		'requested_by',
		'submitted_by',
		'submitted_at',
		'required_at',
	];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'required_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function items(): HasMany
    {
    return $this->hasMany(
        ClinicalRequestItem::class,
        'request_id'
    );
	}

	public function inventory(): BelongsTo
	{
		return $this->belongsTo(
			Inventory::class,
			'warehouse_id',
			'inventory_id'
		);
	}

}
