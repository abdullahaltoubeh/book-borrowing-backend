<?php

namespace App\Notifications;

use App\Models\Order;

/**
 * Sent to every library owner account when a borrower submits an order.
 */
class NewOrderNotification extends LibraryNotification
{
    public function __construct(public Order $order)
    {
        $this->deliverAfterCommit();
    }

    public function kind(): string
    {
        return 'new_order';
    }

    protected function parameters(): array
    {
        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'name' => $this->order->user->name,
            'count' => $this->order->items()->count(),
        ];
    }
}
