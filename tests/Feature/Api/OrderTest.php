<?php

namespace Tests\Feature\Api;

use App\Enums\OrderStatus;
use App\Exceptions\BusinessException;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_borrower_orders_several_books_each_with_its_own_return_date(): void
    {
        $this->freezeTime();
        $borrower = $this->actingAsBorrower();
        $first = Book::factory()->create(['price' => 1500, 'quantity' => 5]);
        $second = Book::factory()->create(['price' => 2000, 'quantity' => 5]);

        $response = $this->postJson(route('v1.orders.store'), $this->payload([
            ['book_id' => $first->id, 'quantity' => 2, 'return_date' => today()->addDays(7)->toDateString()],
            ['book_id' => $second->id, 'quantity' => 1, 'return_date' => today()->addDays(20)->toDateString()],
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.status.value', 'preparing')
            ->assertJsonPath('data.payment_status.value', 'unpaid')
            ->assertJsonPath('data.items_count', 2)
            ->assertJsonPath('data.items.0.return_date', today()->addDays(7)->toDateString())
            ->assertJsonPath('data.items.1.return_date', today()->addDays(20)->toDateString())
            ->assertJsonPath('data.delivery.city', 'Damascus')
            ->assertJsonPath('data.payment.method.value', 'cash_on_delivery')
            ->assertJsonPath('data.total_amount', 5000);

        $order = Order::sole();
        $this->assertTrue($order->user->is($borrower));
        $this->assertMatchesRegularExpression('/^ORD-\d{8}-[A-Z0-9]{6}$/', $order->order_number);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'book_id' => $first->id, 'quantity' => 2, 'return_date' => today()->addDays(7)->toDateString()]);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'book_id' => $second->id, 'quantity' => 1, 'return_date' => today()->addDays(20)->toDateString()]);
    }

    public function test_prices_and_totals_come_from_the_database_not_the_client(): void
    {
        $this->actingAsBorrower();
        $book = Book::factory()->create(['price' => 3000, 'quantity' => 5]);

        $this->postJson(route('v1.orders.store'), $this->payload([
            ['book_id' => $book->id, 'quantity' => 2, 'return_date' => today()->addWeek()->toDateString(), 'unit_price' => 1],
        ]) + ['total_amount' => 1, 'status' => 'sent', 'payment_status' => 'paid'])
            ->assertCreated()
            ->assertJsonPath('data.items.0.unit_price', 3000)
            ->assertJsonPath('data.total_amount', 6000)
            ->assertJsonPath('data.status.value', 'preparing')
            ->assertJsonPath('data.payment_status.value', 'unpaid');
    }

    public function test_the_price_is_snapshotted_at_order_time(): void
    {
        $this->actingAsBorrower();
        $book = Book::factory()->create(['price' => 1000, 'quantity' => 5]);
        $this->postJson(route('v1.orders.store'), $this->payload([
            ['book_id' => $book->id, 'quantity' => 1, 'return_date' => today()->addWeek()->toDateString()],
        ]))->assertCreated();

        $book->update(['price' => 9999]);

        $this->assertEquals(1000, OrderItem::sole()->unit_price);
    }

    public function test_creating_an_order_does_not_deduct_stock(): void
    {
        $this->actingAsBorrower();
        $book = Book::factory()->create(['quantity' => 3]);

        $this->postJson(route('v1.orders.store'), $this->payload([
            ['book_id' => $book->id, 'quantity' => 3, 'return_date' => today()->addWeek()->toDateString()],
        ]))->assertCreated();

        $this->assertSame(3, $book->fresh()->quantity);
        $this->assertNull(Order::sole()->stock_deducted_at);
    }

    public function test_ordering_more_copies_than_available_is_rejected(): void
    {
        $this->actingAsBorrower();
        $book = Book::factory()->create(['title' => 'Sapiens', 'quantity' => 1]);

        $this->withHeader('Accept-Language', 'en')
            ->postJson(route('v1.orders.store'), $this->payload([
                ['book_id' => $book->id, 'quantity' => 2, 'return_date' => today()->addWeek()->toDateString()],
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('code', 'INSUFFICIENT_STOCK')
            ->assertJsonPath('errors', ['items.0.quantity' => ['Only 1 copies of "Sapiens" are available, 2 requested.']]);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_an_out_of_stock_book_cannot_be_ordered(): void
    {
        $this->actingAsBorrower();
        $book = Book::factory()->outOfStock()->create(['title' => '1984']);

        $this->withHeader('Accept-Language', 'ar')
            ->postJson(route('v1.orders.store'), $this->payload([
                ['book_id' => $book->id, 'quantity' => 1, 'return_date' => today()->addWeek()->toDateString()],
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors', ['items.0.quantity' => ['الكتاب «1984» غير متاح حالياً.']]);
    }

    public function test_a_book_deleted_after_validation_is_reported_instead_of_crashing(): void
    {
        $borrower = User::factory()->create();
        $book = Book::factory()->create();
        $book->delete();

        try {
            app(OrderService::class)->create($borrower, $this->payload([
                ['book_id' => $book->id, 'quantity' => 1, 'return_date' => today()->addWeek()->toDateString()],
            ]));
            $this->fail('Expected a business exception.');
        } catch (BusinessException $e) {
            $this->assertSame('INSUFFICIENT_STOCK', $e->errorCode);
            $this->assertArrayHasKey('items.0.book_id', $e->errors);
        }

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_requires_items_location_and_payment_method(): void
    {
        $this->actingAsBorrower();

        $this->postJson(route('v1.orders.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items', 'delivery_address', 'delivery_city', 'payment_method']);
    }

    public function test_each_item_is_validated(): void
    {
        $this->actingAsBorrower();
        $book = Book::factory()->create(['quantity' => 10]);
        $deleted = Book::factory()->create();
        $deleted->delete();

        $this->postJson(route('v1.orders.store'), $this->payload([
            ['book_id' => $book->id, 'quantity' => 0, 'return_date' => today()->toDateString()],
            ['book_id' => $book->id, 'quantity' => 4, 'return_date' => today()->addDays(31)->toDateString()],
            ['book_id' => $deleted->id, 'quantity' => 1, 'return_date' => 'tomorrow'],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'items.0.quantity', 'items.0.return_date', 'items.0.book_id',
                'items.1.quantity', 'items.1.return_date', 'items.1.book_id',
                'items.2.book_id', 'items.2.return_date',
            ]);
    }

    public function test_duplicate_books_get_a_clear_message(): void
    {
        $this->actingAsBorrower();
        $book = Book::factory()->create(['quantity' => 10]);
        $item = ['book_id' => $book->id, 'quantity' => 1, 'return_date' => today()->addWeek()->toDateString()];

        $this->withHeader('Accept-Language', 'ar')
            ->postJson(route('v1.orders.store'), $this->payload([$item, $item]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.book_id' => 'لا يمكن تكرار الكتاب نفسه داخل الطلب.']);
    }

    public function test_an_order_is_limited_in_number_of_books(): void
    {
        config(['library.max_items_per_order' => 2]);
        $this->actingAsBorrower();
        $items = Book::factory()->count(3)->create()->map(fn (Book $book) => [
            'book_id' => $book->id, 'quantity' => 1, 'return_date' => today()->addWeek()->toDateString(),
        ])->all();

        $this->postJson(route('v1.orders.store'), $this->payload($items))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);
    }

    public function test_electronic_payment_requires_a_reference(): void
    {
        $this->actingAsBorrower();
        $book = Book::factory()->create();
        $payload = $this->payload([['book_id' => $book->id, 'quantity' => 1, 'return_date' => today()->addWeek()->toDateString()]]);

        $this->postJson(route('v1.orders.store'), ['payment_method' => 'bank_transfer'] + $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['payment_reference']);

        $this->postJson(route('v1.orders.store'), ['payment_method' => 'bank_transfer', 'payment_reference' => 'TRX-991'] + $payload)
            ->assertCreated()
            ->assertJsonPath('data.payment.reference', 'TRX-991');
    }

    public function test_admin_cannot_place_orders(): void
    {
        $this->actingAsAdmin();

        $this->postJson(route('v1.orders.store'), [])->assertForbidden();
    }

    public function test_borrower_lists_only_their_own_orders(): void
    {
        $borrower = $this->actingAsBorrower();
        $mine = OrderItem::factory()->for(Order::factory()->for($borrower))->create()->order;
        Order::factory()->create();

        $this->getJson(route('v1.orders.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id)
            ->assertJsonPath('data.0.items.0.book.id', $mine->items->first()->book_id);
    }

    public function test_borrower_views_current_orders_and_the_archive_separately(): void
    {
        $borrower = $this->actingAsBorrower();
        $active = Order::factory()->for($borrower)->sent()->create();
        $archived = Order::factory()->for($borrower)->received()->create();

        $this->getJson(route('v1.orders.index', ['archived' => 1]))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $archived->id);

        $this->getJson(route('v1.orders.index', ['archived' => 0]))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $active->id);

        $this->getJson(route('v1.orders.index', ['status' => 'sent']))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.status.label', OrderStatus::Sent->label());
    }

    public function test_borrower_sees_order_details_with_books_and_remaining_days(): void
    {
        $this->freezeTime();
        $borrower = $this->actingAsBorrower();
        $item = OrderItem::factory()->for(Order::factory()->for($borrower)->sent())->create(['return_date' => today()->addDays(5)]);

        $this->getJson(route('v1.orders.show', $item->order))
            ->assertOk()
            ->assertJsonPath('data.status.value', 'sent')
            ->assertJsonPath('data.items.0.book.title', $item->book->title)
            ->assertJsonPath('data.items.0.days_remaining', 5)
            ->assertJsonPath('data.items.0.is_overdue', false);
    }

    public function test_borrower_cannot_see_another_users_order(): void
    {
        $this->actingAsBorrower();
        $foreign = Order::factory()->for(User::factory())->create();

        $this->getJson(route('v1.orders.show', $foreign))
            ->assertNotFound()
            ->assertJsonPath('code', 'NOT_FOUND');
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function payload(array $items): array
    {
        return [
            'items' => $items,
            'delivery_address' => 'Mezzeh, Street 10, Building 4',
            'delivery_city' => 'Damascus',
            'latitude' => 33.5138,
            'longitude' => 36.2765,
            'payment_method' => 'cash_on_delivery',
            'notes' => 'Call before arriving',
        ];
    }
}
