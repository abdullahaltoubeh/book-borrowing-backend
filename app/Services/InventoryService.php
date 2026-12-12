<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\BusinessException;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;

/**
 * The only place that changes book stock as a consequence of borrowing.
 *
 * Concurrency strategy: every method runs inside a transaction and takes
 * row locks (SELECT ... FOR UPDATE) on the rows it reads before deciding,
 * so two simultaneous requests can never both pass the same stock check.
 * Book rows are always locked in ascending id order to avoid deadlocks.
 */
class InventoryService
{
    /**
     * Deducts the stock of every book in the order (status -> "sent").
     *
     * Must be called inside a transaction with the order row already locked;
     * OrderStatusService guarantees both. All-or-nothing: if any book is short,
     * nothing is deducted.
     *
     * @throws BusinessException INSUFFICIENT_STOCK | STOCK_ALREADY_DEDUCTED
     */
    public function deductForOrder(Order $lockedOrder): void
    {
        if ($lockedOrder->isStockDeducted()) {
            throw new BusinessException(__('messages.order.stock_already_deducted'), 'STOCK_ALREADY_DEDUCTED', 409);
        }

        $items = $lockedOrder->items()->get();

        $books = Book::withTrashed()
            ->whereIn('id', $items->pluck('book_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $shortages = [];

        foreach ($items as $item) {
            $book = $books[$item->book_id];

            if ($book->quantity < $item->quantity) {
                // Keyed by order item id (items[].id in the order resource).
                $shortages["order_items.{$item->id}"] = [__('messages.order.insufficient_stock_item', [
                    'title' => $book->title,
                    'available' => $book->quantity,
                    'requested' => $item->quantity,
                ])];
            }
        }

        if ($shortages !== []) {
            throw new BusinessException(__('messages.order.insufficient_stock'), 'INSUFFICIENT_STOCK', 409, $shortages);
        }

        foreach ($items as $item) {
            $books[$item->book_id]->decrement('quantity', $item->quantity);
        }

        $lockedOrder->stock_deducted_at = now();
    }

    /**
     * Records that the borrower returned one book of an order and puts the
     * copies back on the shelf. Idempotent-safe: a second call is rejected.
     *
     * @throws BusinessException ITEM_NOT_BORROWED | ITEM_ALREADY_RETURNED
     */
    public function returnItem(OrderItem $item): OrderItem
    {
        return DB::transaction(function () use ($item): OrderItem {
            $lockedItem = OrderItem::whereKey($item->getKey())->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($lockedItem->order_id)->lockForUpdate()->firstOrFail();

            if (! in_array($order->status, OrderStatus::borrowedStatuses(), true) || ! $order->isStockDeducted()) {
                throw new BusinessException(__('messages.order.item_not_borrowed'), 'ITEM_NOT_BORROWED', 409);
            }

            if ($lockedItem->isReturned()) {
                throw new BusinessException(__('messages.order.item_already_returned'), 'ITEM_ALREADY_RETURNED', 409);
            }

            Book::withTrashed()->whereKey($lockedItem->book_id)->lockForUpdate()->firstOrFail()
                ->increment('quantity', $lockedItem->quantity);

            $lockedItem->returned_at = now();
            $lockedItem->save();

            return $lockedItem;
        });
    }
}
