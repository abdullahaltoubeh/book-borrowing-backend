<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Creates borrowing orders.
 *
 * Stock is only CHECKED here (approved decision D2), never deducted:
 * the project requires deduction when the owner marks the order as "sent".
 */
class OrderService
{
    /**
     * @param  array{
     *     items: list<array{book_id: int, quantity: int, return_date: string}>,
     *     delivery_address: string, delivery_city: string,
     *     latitude?: float|null, longitude?: float|null,
     *     payment_method: string, payment_reference?: string|null, notes?: string|null
     * }  $data  validated input from StoreOrderRequest
     *
     * @throws BusinessException INSUFFICIENT_STOCK
     */
    public function create(User $borrower, array $data): Order
    {
        $order = $this->persist($borrower, $data);

        Notification::send(User::admins()->get(), new NewOrderNotification($order));

        return $order;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function persist(User $borrower, array $data): Order
    {
        return DB::transaction(function () use ($borrower, $data): Order {
            $books = Book::whereIn('id', Arr::pluck($data['items'], 'book_id'))->get()->keyBy('id');

            $this->ensureCurrentlyAvailable($data['items'], $books->all());

            $order = new Order(Arr::only($data, (new Order)->getFillable()));
            $order->user()->associate($borrower);
            $order->order_number = Order::generateOrderNumber();
            $order->total_amount = 0;
            $order->save();

            $total = 0;

            foreach ($data['items'] as $item) {
                $book = $books[$item['book_id']];

                $order->items()->create([
                    'book_id' => $book->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $book->price,
                    'return_date' => $item['return_date'],
                ]);

                $total += (float) $book->price * $item['quantity'];
            }

            $order->total_amount = round($total, 2);
            $order->save();

            return $order;
        });
    }

    /**
     * @param  list<array{book_id: int, quantity: int, return_date: string}>  $items
     * @param  array<int, Book>  $books
     *
     * @throws BusinessException
     */
    private function ensureCurrentlyAvailable(array $items, array $books): void
    {
        $errors = [];

        foreach ($items as $index => $item) {
            $book = $books[$item['book_id']] ?? null;

            // Deleted by the owner after the request passed validation.
            if ($book === null) {
                $errors["items.{$index}.book_id"] = [__('messages.order.book_removed')];

                continue;
            }

            if ($book->quantity >= $item['quantity']) {
                continue;
            }

            $errors["items.{$index}.quantity"] = [$book->quantity === 0
                ? __('messages.order.book_unavailable', ['title' => $book->title])
                : __('messages.order.insufficient_stock_item', [
                    'title' => $book->title,
                    'available' => $book->quantity,
                    'requested' => $item['quantity'],
                ])];
        }

        if ($errors !== []) {
            throw new BusinessException(__('messages.order.insufficient_stock'), 'INSUFFICIENT_STOCK', 422, $errors);
        }
    }
}
