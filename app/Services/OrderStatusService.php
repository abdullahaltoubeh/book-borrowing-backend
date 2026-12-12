<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BusinessException;
use App\Models\Order;
use App\Notifications\OrderStatusChangedNotification;
use Illuminate\Support\Facades\DB;

/**
 * Order lifecycle (state machine) and payment status.
 *
 *   preparing --(admin)--> sent --(admin or owning borrower)--> received
 *
 * Forward-only, one step at a time. Entering "sent" deducts stock through
 * InventoryService in the same transaction, so a status change and its stock
 * movement either both happen or neither does.
 */
class OrderStatusService
{
    public function __construct(private readonly InventoryService $inventory) {}

    /**
     * @throws BusinessException INVALID_STATUS_TRANSITION | INSUFFICIENT_STOCK | STOCK_ALREADY_DEDUCTED
     */
    public function transition(Order $order, OrderStatus $target, bool $notifyBorrower = true): Order
    {
        $updated = $this->applyTransition($order, $target);

        if ($notifyBorrower) {
            $updated->user->notify(new OrderStatusChangedNotification($updated));
        }

        return $updated;
    }

    private function applyTransition(Order $order, OrderStatus $target): Order
    {
        return DB::transaction(function () use ($order, $target): Order {
            // Re-read under lock: the in-memory model may be stale if another
            // request changed the order a moment ago (double click, retry...).
            $locked = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->status->canTransitionTo($target)) {
                throw new BusinessException(__('messages.order.invalid_transition', [
                    'from' => $locked->status->label(),
                    'to' => $target->label(),
                ]), 'INVALID_STATUS_TRANSITION', 409);
            }

            if ($target === OrderStatus::Sent) {
                $this->inventory->deductForOrder($locked);
                $locked->sent_at = now();
            }

            if ($target === OrderStatus::Received) {
                $locked->received_at = now();
            }

            $locked->status = $target;
            $locked->save();

            return $locked;
        });
    }

    /**
     * Borrower-side action (approved decision D1): confirm that a sent order arrived.
     * No notification: the borrower performed the change themselves.
     */
    public function confirmReceipt(Order $order): Order
    {
        return $this->transition($order, OrderStatus::Received, notifyBorrower: false);
    }

    /**
     * Payment status is independent of the order status and may be corrected
     * in both directions by the owner (approved decision D5).
     *
     * @throws BusinessException PAYMENT_STATUS_UNCHANGED
     */
    public function updatePaymentStatus(Order $order, PaymentStatus $target): Order
    {
        return DB::transaction(function () use ($order, $target): Order {
            $locked = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->payment_status === $target) {
                throw new BusinessException(
                    __('messages.order.payment_status_unchanged', ['status' => $target->label()]),
                    'PAYMENT_STATUS_UNCHANGED',
                    409,
                );
            }

            $locked->payment_status = $target;
            $locked->paid_at = $target === PaymentStatus::Paid ? now() : null;
            $locked->save();

            return $locked;
        });
    }
}
