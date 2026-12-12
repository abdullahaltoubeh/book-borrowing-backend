<?php

namespace App\Notifications;

use App\Enums\ReminderType;
use App\Models\OrderItem;

/**
 * Tells the borrower how much time is left (or how late they are) to return one book.
 */
class ReturnReminderNotification extends LibraryNotification
{
    public function __construct(
        public OrderItem $item,
        public ReminderType $type,
    ) {
        $this->deliverAfterCommit();
    }

    public function kind(): string
    {
        return 'return_'.$this->type->value;
    }

    protected function parameters(): array
    {
        return [
            'order_id' => $this->item->order_id,
            'order_item_id' => $this->item->id,
            'order_number' => $this->item->order->order_number,
            'book' => $this->item->book->title,
            'date' => $this->item->return_date->toDateString(),
            'days' => abs($this->item->days_remaining),
        ];
    }
}
