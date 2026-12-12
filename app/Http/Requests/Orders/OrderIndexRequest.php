<?php

namespace App\Http\Requests\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters for order listings.
 *
 * Borrower: status, archived (1 = received orders only, 0 = active orders only).
 * Admin additionally: search, payment_status, from, to (order creation date range).
 */
class OrderIndexRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::enum(OrderStatus::class)],
            'archived' => ['sometimes', 'boolean'],
            'payment_status' => ['sometimes', Rule::enum(PaymentStatus::class)],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:from'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ];
    }
}
