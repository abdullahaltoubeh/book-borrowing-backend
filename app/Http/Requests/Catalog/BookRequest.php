<?php

namespace App\Http\Requests\Catalog;

use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Used for both create (POST) and update (PUT/PATCH).
 * Covers every field the project PDF requires: title, category, author,
 * available quantity, price and description (+ optional cover image).
 *
 * File uploads must be sent as multipart/form-data; for updates use
 * POST with "_method=PUT" because PHP does not parse multipart PUT bodies.
 */
class BookRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Book|null $book */
        $book = $this->route('book');
        $presence = $book ? 'sometimes' : 'required';

        return [
            'title' => [$presence, 'required', 'string', 'max:255'],
            'author' => [$presence, 'required', 'string', 'max:255'],
            'category_id' => [$presence, 'required', 'integer', 'exists:categories,id'],
            'quantity' => [$presence, 'required', 'integer', 'min:0', 'max:100000'],
            'price' => [$presence, 'required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'cover_image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
