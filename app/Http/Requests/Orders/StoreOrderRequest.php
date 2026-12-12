<?php

namespace App\Http\Requests\Orders;

use App\Enums\PaymentMethod;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A borrowing order: one or more books, each with its own quantity and return date,
 * plus delivery location and payment information.
 *
 * Prices and stock are never accepted from the client; any extra keys
 * (e.g. "unit_price", "total_amount") are ignored because only validated
 * data reaches the service.
 */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Order::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxReturnDate = today()->addDays(config('library.max_borrow_days'))->toDateString();

        return [
            'items' => ['required', 'array', 'min:1', 'max:'.config('library.max_items_per_order')],
            'items.*' => ['required', 'array'],
            'items.*.book_id' => ['required', 'integer', 'distinct', Rule::exists('books', 'id')->withoutTrashed()],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.config('library.max_copies_per_book')],
            // A concrete date (not "today") so the error message shows a real date in both languages.
            'items.*.return_date' => ['required', 'date_format:Y-m-d', 'after:'.today()->toDateString(), 'before_or_equal:'.$maxReturnDate],

            'delivery_address' => ['required', 'string', 'max:500'],
            'delivery_city' => ['required', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],

            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'payment_reference' => [
                Rule::requiredIf(fn () => PaymentMethod::tryFrom((string) $this->input('payment_method'))?->requiresReference() ?? false),
                'nullable', 'string', 'max:100',
            ],

            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
