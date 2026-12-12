<?php

namespace App\Http\Resources;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Book
 */
class BookResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'author' => $this->author,
            'description' => $this->description,
            'available_quantity' => $this->quantity,
            'is_available' => $this->is_available,
            'price' => (float) $this->price,
            'cover_image_url' => $this->cover_image_url,
            'category' => CategoryResource::make($this->whenLoaded('category')),
            'is_favorite' => $this->whenHas('is_favorite', fn ($value) => (bool) $value),
            'is_deleted' => $this->when($this->trashed(), true),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
