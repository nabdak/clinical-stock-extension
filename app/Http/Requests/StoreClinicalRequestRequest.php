<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


class StoreClinicalRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'department_name' => [
                'required',
                'string',
                'max:150',
            ],

            'department_reference' => [
                'nullable',
                'string',
                'max:100',
            ],

            'warehouse_id' => [
                'required',
                'string',
                'max:100',
                Rule::exists('inventories', 'inventory_id')
                    ->where('is_active', true),
            ],

            'request_type' => [
                'required',
                'string',
                'max:50',
            ],

            'clinical_reference' => [
                'nullable',
                'string',
                'max:150',
            ],

            'clinical_notes' => [
                'nullable',
                'string',
            ],

            'required_at' => [
                'nullable',
                'date',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*' => [
                'required',
                'array:inventory_item_id,requested_quantity,line_notes',
            ],

            'items.*.inventory_item_id' => [
                'required',
                'string',
                'max:100',
                'distinct',
                Rule::exists('inventory_items', 'inventory_item_id')
                    ->where('is_active', true),
            ],

            'items.*.requested_quantity' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,3',
            ],

            'items.*.line_notes' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'warehouse_id.exists' =>
                'The selected warehouse does not exist or is inactive.',

            'items.required' =>
                'At least one medical item is required.',

            'items.min' =>
                'A request must contain at least one item.',

            'items.*.inventory_item_id.distinct' =>
                'Duplicate inventory items are not allowed.',

            'items.*.inventory_item_id.exists' =>
                'One or more selected products do not exist or are inactive.',

            'items.*.requested_quantity.gt' =>
                'Requested quantity must be greater than zero.',

            'items.*.requested_quantity.decimal' =>
                'Quantity must have no more than three decimal places.',
        ];
    }
}