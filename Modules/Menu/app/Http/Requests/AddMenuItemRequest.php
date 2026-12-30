<?php

namespace Modules\Menu\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddMenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // validation rules
    public function rules(): array
    {
        return [
            // category must exist and not be deleted
            'category_id' => [
                'required', 'integer',
                Rule::exists('menu_categories', 'id')->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            // price can't be negative
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'image' => ['nullable', 'string', 'max:2048'],
            'is_available' => ['sometimes', 'boolean'],
        ];
    }
}
