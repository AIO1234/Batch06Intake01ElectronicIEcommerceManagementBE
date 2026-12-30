<?php

namespace Modules\Menu\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddMenuCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // validation rules
    public function rules(): array
    {
        return [
            // name must be unique among categories that are not deleted
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('menu_categories', 'name')->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
