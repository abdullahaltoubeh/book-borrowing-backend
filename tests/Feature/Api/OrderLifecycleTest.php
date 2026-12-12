<?php

namespace Tests\Feature\Api;

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Order status machine, automatic stock deduction, payment status and returns.
 */
class OrderLifecycleTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_marking_an_order_as_sent_deducts_the_stock_of_every_book(): void
    {
        $this->freezeTime();
        [$order, $first, $second] = $this->orderWithTwoBooks(stock: [5, 3], requested: [2, 3]);
        $this->actingAsAdmin();

        $this->patchJson(route('v1.admin.orders.status', $order), ['status' => 'sent'])
            ->assertOk()
            ->assertJsonPath('data.status.value', 'sent')
            ->assertJsonPath('data.sent_at', now()->toIso8601String());

        $this->assertSame(3, $first->fresh()->quantity);
        $this->assertSame(0, $second->fresh()->quantity);
        $this->assertNotNull($order->fresh()->stock_deducted_at);
    }

    public function test_sending_the_same_order_twice_deducts_only_once(): void
    {
        [$order, $book] = $this->orderWithTwoBooks(stock: [5, 5], requested: [2, 1]);
        $this->actingAsAdmin();

        $this->patchJson(route('v1.admin.orders.status', $order), ['status' => 'sent'])->assertOk();
        $this->patchJson(route('v1.admin.orders.status', $order), ['status' => 'sent'])
            ->assertConflict()
            ->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');

        $this->assertSame(3, $book->fresh()->quantity);
    }

    public function test_stock_shortage_at_send_time_changes_nothing(): void
    {
        [$order, $first, $second] = $this->orderWithTwoBooks(stock: [5, 5], requested: [2, 3]);
        $second->update(['quantity' => 1]);
        $this->actingAsAdmin();

        $this->withHeader('Accept-Language', 'en')
            ->patchJson(route('v1.admin.orders.status', $order), ['status' => 'sent'])
            ->assertConflict()
            ->assertJsonPath('code', 'INSUFFICIENT_STOCK')
            ->assertJsonCount(1, 'errors');

        $this->assertSame(5, $first->fresh()->quantity, 'All-or-nothing: the available book must not be deducted either.');
        $this->assertSame(1, $second->fresh()->quantity);
        $this->assertSame('preparing', $order->fresh()->status->value);
        $this->assertNull($order->fresh()->stock_deducted_at);
    }

    public function test_two_orders_competing_for_the_last_copy(): void
    {
        $book = Book::factory()->create(['quantity' => 1]);
        $firstOrder = OrderItem::factory()->for($book)->create(['quantity' => 1])->order;
        $secondOrder = OrderItem::factory()->for($book)->create(['quantity' => 1])->order;
        $this->actingAsAdmin();

        $this->patchJson(route('v1.admin.orders.status', $firstOrder), ['status' => 'sent'])->assertOk();
        $this->patchJson(route('v1.admin.orders.status', $secondOrder), ['status' => 'sent'])
            ->assertConflict()
            ->assertJsonPath('code', 'INSUFFICIENT_STOCK');

        $this->assertSame(0, $book->fresh()->quantity);
    }

    public function test_an_order_cannot_skip_sent_or_move_backwards(): void
    {
        $preparing = OrderItem::factory()->create()->order;
        $sent = Order::factory()->sent()->create();
        $received = Order::factory()->received()->create();
        $this->actingAsAdmin();

        $this->withHeader('Accept-Language', 'ar')
            ->patchJson(route('v1.admin.orders.status', $preparing), ['status' => 'received'])
            ->assertConflict()
            ->assertJsonPath('message', 'لا يمكن تغيير حالة الطلب من "قيد التحضير" إلى "مستلمة".');
        $this->patchJson(route('v1.admin.orders.status', $sent), ['status' => 'preparing'])->assertConflict();
        $this->patchJson(route('v1.admin.orders.status', $received), ['status' => 'sent'])->assertConflict();
        $this->patchJson(route('v1.admin.orders.status', $received), ['status' => 'received'])->assertConflict();

        $this->assertSame('preparing', $preparing->fresh()->status->value);
    }

    public function test_admin_marks_a_sent_order_as_received(): void
    {
        $order = Order::factory()->sent()->create();
        $this->actingAsAdmin();

        $this->patchJson(route('v1.admin.orders.status', $order), ['status' => 'received'])
            ->assertOk()
            ->assertJsonPath('data.status.value', 'received');

        $this->assertNotNull($order->fresh()->received_at);
    }

    public function test_invalid_status_value_is_a_validation_error(): void
    {
        $order = Order::factory()->create();
        $this->actingAsAdmin();

        $this->patchJson(route('v1.admin.orders.status', $order), ['status' => 'lost'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_borrower_confirms_receipt_of_their_sent_order(): void
    {
        $borrower = $this->actingAsBorrower();
        $order = Order::factory()->for($borrower)->sent()->create();

        $this->patchJson(route('v1.orders.confirm-receipt', $order))
            ->assertOk()
            ->assertJsonPath('data.status.value', 'received');
    }

    public function test_borrower_cannot_confirm_receipt_before_the_order_is_sent(): void
    {
        $borrower = $this->actingAsBorrower();
        $order = Order::factory()->for($borrower)->create();

        $this->patchJson(route('v1.orders.confirm-receipt', $order))
            ->assertConflict()
            ->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');
    }

    public function test_borrower_cannot_confirm_receipt_of_another_users_order(): void
    {
        $this->actingAsBorrower();
        $foreign = Order::factory()->for(User::factory())->sent()->create();

        $this->patchJson(route('v1.orders.confirm-receipt', $foreign))->assertNotFound();

        $this->assertSame('sent', $foreign->fresh()->status->value);
    }

    public function test_borrower_cannot_use_admin_order_endpoints(): void
    {
        $borrower = $this->actingAsBorrower();
        $order = Order::factory()->for($borrower)->create();

        $this->getJson(route('v1.admin.orders.index'))->assertForbidden();
        $this->patchJson(route('v1.admin.orders.status', $order), ['status' => 'sent'])->assertForbidden();
        $this->patchJson(route('v1.admin.orders.payment-status', $order), ['payment_status' => 'paid'])->assertForbidden();

        $this->assertSame('preparing', $order->fresh()->status->value);
    }

    public function test_admin_changes_payment_status_both_ways(): void
    {
        $this->freezeTime();
        $order = Order::factory()->create();
        $this->actingAsAdmin();

        $this->patchJson(route('v1.admin.orders.payment-status', $order), ['payment_status' => 'paid'])
            ->assertOk()
            ->assertJsonPath('data.payment_status.value', 'paid')
            ->assertJsonPath('data.paid_at', now()->toIso8601String());

        $this->patchJson(route('v1.admin.orders.payment-status', $order), ['payment_status' => 'unpaid'])
            ->assertOk()
            ->assertJsonPath('data.paid_at', null);
    }

    public function test_setting_the_same_payment_status_is_rejected(): void
    {
        $order = Order::factory()->create();
        $this->actingAsAdmin();

        $this->patchJson(route('v1.admin.orders.payment-status', $order), ['payment_status' => 'unpaid'])
            ->assertConflict()
            ->assertJsonPath('code', 'PAYMENT_STATUS_UNCHANGED');

        $this->patchJson(route('v1.admin.orders.payment-status', $order), ['payment_status' => 'refunded'])
            ->assertUnprocessable();
    }

    public function test_admin_lists_all_orders_with_borrower_details(): void
    {
        Order::factory()->count(3)->create();
        $this->actingAsAdmin();

        $this->getJson(route('v1.admin.orders.index'))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => [['order_number', 'status', 'payment_status', 'borrower' => ['name', 'phone']]], 'meta']);
    }

    public function test_admin_filters_orders_by_status_and_payment_status(): void
    {
        $sentUnpaid = Order::factory()->sent()->create();
        Order::factory()->create();
        $this->actingAsAdmin();
        $this->patchJson(route('v1.admin.orders.payment-status', Order::factory()->sent()->create()), ['payment_status' => 'paid']);

        $this->getJson(route('v1.admin.orders.index', ['status' => 'sent', 'payment_status' => 'unpaid']))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $sentUnpaid->id);
    }

    public function test_admin_searches_orders_by_number_name_or_phone(): void
    {
        $borrower = User::factory()->create(['name' => 'Layla Haddad', 'phone' => '+963944556677']);
        $order = Order::factory()->for($borrower)->create();
        Order::factory()->create();
        $this->actingAsAdmin();

        foreach ([$order->order_number, 'Layla', '944556677'] as $term) {
            $this->getJson(route('v1.admin.orders.index', ['search' => $term]))
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $order->id);
        }
    }

    public function test_admin_filters_orders_by_date_range(): void
    {
        $old = Order::factory()->create(['created_at' => '2026-01-10 12:00:00']);
        Order::factory()->create(['created_at' => '2026-03-01 12:00:00']);
        $this->actingAsAdmin();

        $this->getJson(route('v1.admin.orders.index', ['from' => '2026-01-01', 'to' => '2026-01-31']))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $old->id);

        $this->getJson(route('v1.admin.orders.index', ['from' => '2026-02-01', 'to' => '2026-01-01']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['to']);
    }

    public function test_admin_sees_order_details_including_borrower_information(): void
    {
        $item = OrderItem::factory()->create();
        $this->actingAsAdmin();

        $this->getJson(route('v1.admin.orders.show', $item->order))
            ->assertOk()
            ->assertJsonPath('data.borrower.phone', $item->order->user->phone)
            ->assertJsonPath('data.delivery.address', $item->order->delivery_address)
            ->assertJsonPath('data.items.0.book.id', $item->book_id);
    }

    public function test_returning_a_book_restores_its_stock_once(): void
    {
        $book = Book::factory()->create(['quantity' => 4]);
        $item = OrderItem::factory()->for($book)->create(['quantity' => 2]);
        $this->actingAsAdmin();
        $this->patchJson(route('v1.admin.orders.status', $item->order), ['status' => 'sent'])->assertOk();
        $this->assertSame(2, $book->fresh()->quantity);

        $this->patchJson(route('v1.admin.order-items.return', $item))
            ->assertOk()
            ->assertJsonPath('data.is_returned', true)
            ->assertJsonPath('data.days_remaining', null);
        $this->patchJson(route('v1.admin.order-items.return', $item))
            ->assertConflict()
            ->assertJsonPath('code', 'ITEM_ALREADY_RETURNED');

        $this->assertSame(4, $book->fresh()->quantity);
    }

    public function test_a_book_cannot_be_returned_before_the_order_is_sent(): void
    {
        $item = OrderItem::factory()->create();
        $this->actingAsAdmin();

        $this->patchJson(route('v1.admin.order-items.return', $item))
            ->assertConflict()
            ->assertJsonPath('code', 'ITEM_NOT_BORROWED');
    }

    /**
     * @param  array{int, int}  $stock
     * @param  array{int, int}  $requested
     * @return array{Order, Book, Book}
     */
    private function orderWithTwoBooks(array $stock, array $requested): array
    {
        $order = Order::factory()->create();
        $first = Book::factory()->create(['quantity' => $stock[0]]);
        $second = Book::factory()->create(['quantity' => $stock[1]]);
        OrderItem::factory()->for($order)->for($first)->create(['quantity' => $requested[0]]);
        OrderItem::factory()->for($order)->for($second)->create(['quantity' => $requested[1]]);

        return [$order, $first, $second];
    }
}
