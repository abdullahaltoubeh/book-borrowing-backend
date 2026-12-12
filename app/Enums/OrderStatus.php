<?php

namespace App\Enums;

/**
 * Borrowing order lifecycle: preparing -> sent -> received.
 *
 * Transitions are strictly forward-only and cannot skip "sent",
 * because entering "sent" is what deducts the book stock.
 */
enum OrderStatus: string
{
    use HasTranslatableLabel;

    case Preparing = 'preparing';
    case Sent = 'sent';
    case Received = 'received';

    protected static function translationGroup(): string
    {
        return 'order_status';
    }

    public function nextStatus(): ?self
    {
        return match ($this) {
            self::Preparing => self::Sent,
            self::Sent => self::Received,
            self::Received => null,
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return $this->nextStatus() === $target;
    }

    /**
     * Statuses in which the books are physically with the borrower
     * (stock already deducted).
     *
     * @return list<self>
     */
    public static function borrowedStatuses(): array
    {
        return [self::Sent, self::Received];
    }
}
