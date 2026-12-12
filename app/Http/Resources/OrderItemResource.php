<?php

namespace App\Http\Resources;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One book inside a borrowing order, with its own return date.
 *
 * @mixin OrderItem
 */
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isReturned = $this->isReturned();

        return [
            'id' => $this->id,
            'book' => BookResource::make($this->whenLoaded('book')),
            'quantity' => $this->quantity,
            'unit_price' => (float) $this->unit_price,
            'subtotal' => $this->subtotal,
            'return_date' => $this->return_date->toDateString(),
            'days_remaining' => $isReturned ? null : $this->days_remaining,
            'is_overdue' => ! $isReturned && $this->days_remaining < 0,
            'is_returned' => $isReturned,
            'returned_at' => $this->returned_at?->toIso8601String(),
        ];
    }
}
