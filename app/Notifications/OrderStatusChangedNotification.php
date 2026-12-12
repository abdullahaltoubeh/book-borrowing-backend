<?php

namespace App\Notifications;

use App\Models\Order;

/**
 * Sent to the borrower when the owner moves their order to a new status.
 * "status" is stored as the enum value and translated when read.
 */
class OrderStatusChangedNotification extends LibraryNotification
{
    public function __construct(public Order $order)
    {
        $this->deliverAfterCommit();
    }

    public function kind(): string
    {
        return 'order_status_changed';
    }

    protected function parameters(): array
    {
        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'status' => $this->order->status->value,
        ];
    }
}
