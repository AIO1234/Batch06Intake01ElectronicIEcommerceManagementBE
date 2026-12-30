<?php

namespace Modules\Order\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Normalize table numbers and tag legacy menu-only payloads before validation.
    protected function prepareForValidation(): void
    {
        if (is_scalar($this->table_number)) {
            $this->merge(['table_number' => (string) $this->table_number]);
        }

        $items = $this->input('items');
        if (is_array($items)) {
            foreach ($items as $index => $item) {
                if (
                    is_array($item) &&
                    !array_key_exists('type', $item) &&
                    !empty($item['menu_item_id'])
                ) {
                    $items[$index]['type'] = 'menu';
                }
            }

            $this->merge(['items' => $items]);
        }
    }

    // Menu prices and names are intentionally prohibited in requests; the repository loads them from Menu.
    public function rules(): array
    {
        $rules = [
            'table_number' => ['required', 'string', 'max:20'],
            'note' => ['nullable', 'string', 'max:200'],
            'status' => ['sometimes', 'required', 'string', Rule::in(['Pending', 'Preparing', 'Ready', 'Served', 'Completed'])],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.type' => ['required', Rule::in(['menu', 'manual'])],
            'items.*.menu_item_id' => [
                'nullable',
                'integer',
                Rule::exists('menu_items', 'id'),
            ],
            'items.*.item_name' => ['nullable', 'string', 'max:150'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ];

        foreach ($this->input('items', []) as $index => $item) {
            if (!is_array($item)) {
                continue;
            }

            if (($item['type'] ?? null) === 'menu') {
                $rules["items.$index.menu_item_id"] = [
                    'required',
                    'integer',
                    Rule::exists('menu_items', 'id'),
                ];
                $rules["items.$index.item_name"] = ['prohibited'];
                $rules["items.$index.unit_price"] = ['prohibited'];
            } elseif (($item['type'] ?? null) === 'manual') {
                $rules["items.$index.menu_item_id"] = ['prohibited'];
                $rules["items.$index.item_name"] = ['required', 'string', 'max:150', 'not_regex:/^\s*$/'];
                $rules["items.$index.unit_price"] = [
                    'required',
                    'numeric',
                    'min:0',
                    'max:99999999.99',
                    'decimal:0,2',
                ];
            }
        }

        return $rules;
    }
}
