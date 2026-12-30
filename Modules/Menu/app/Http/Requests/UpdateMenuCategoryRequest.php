<?php

namespace Modules\Menu\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMenuCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // validation rules, sometimes = only check fields that are sent
    public function rules(): array
    {
        return [
            // same name is fine for this category itself
            'name' => [
                'sometimes', 'required', 'string', 'max:100',
                Rule::unique('menu_categories', 'name')
                    ->ignore($this->route('id'))
                    ->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
