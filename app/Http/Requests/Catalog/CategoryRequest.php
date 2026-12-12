<?php

namespace App\Http\Requests\Catalog;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Used for both create (POST) and update (PUT/PATCH).
 * On update every field is optional and uniqueness ignores the edited category.
 */
class CategoryRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Category|null $category */
        $category = $this->route('category');
        $presence = $category ? 'sometimes' : 'required';

        return [
            'name_ar' => [$presence, 'required', 'string', 'max:100', Rule::unique('categories', 'name_ar')->ignore($category)],
            'name_en' => [$presence, 'required', 'string', 'max:100', Rule::unique('categories', 'name_en')->ignore($category)],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
