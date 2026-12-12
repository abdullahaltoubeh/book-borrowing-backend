<?php

namespace Tests\Feature;

use App\Enums\ReminderType;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ReturnReminder;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Verifies the schema-level guarantees the business logic relies on.
 */
class DatabaseIntegrityTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeders_create_admin_catalog_and_demo_borrower(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('phone', '+963999999999')->sole();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertSame(4, Category::count());
        $this->assertSame(11, Book::count());
        $this->assertTrue(User::where('phone', '+963911111111')->sole()->isBorrower());
    }

    public function test_seeders_are_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(2, User::count());
        $this->assertSame(11, Book::count());
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = User::create([
            'name' => 'Attacker',
            'phone' => '+963933333333',
            'password' => 'Password@123',
            'role' => 'admin',
        ]);

        $this->assertSame(UserRole::Borrower, $user->fresh()->role);
    }

    public function test_order_status_and_totals_cannot_be_mass_assigned(): void
    {
        $order = new Order([
            'status' => 'sent',
            'payment_status' => 'paid',
            'total_amount' => 1,
            'stock_deducted_at' => now(),
        ]);

        $this->assertSame('preparing', $order->getAttributes()['status']);
        $this->assertSame('unpaid', $order->getAttributes()['payment_status']);
        $this->assertArrayNotHasKey('total_amount', $order->getAttributes());
        $this->assertArrayNotHasKey('stock_deducted_at', $order->getAttributes());
    }

    public function test_book_quantity_can_never_become_negative(): void
    {
        $book = Book::factory()->create(['quantity' => 1]);

        $this->expectException(QueryException::class);

        Book::whereKey($book->id)->decrement('quantity', 2);
    }

    public function test_category_with_books_cannot_be_deleted(): void
    {
        $book = Book::factory()->create();

        $this->expectException(QueryException::class);

        $book->category->delete();
    }

    public function test_order_contains_many_books_each_with_its_own_return_date(): void
    {
        $order = Order::factory()->create();
        [$first, $second] = Book::factory()->count(2)->create();

        $order->items()->create(['book_id' => $first->id, 'quantity' => 1, 'unit_price' => 100, 'return_date' => today()->addDays(7)]);
        $order->items()->create(['book_id' => $second->id, 'quantity' => 2, 'unit_price' => 200, 'return_date' => today()->addDays(21)]);

        $items = $order->items()->with('book.category')->orderBy('id')->get();

        $this->assertCount(2, $items);
        $this->assertTrue($items[0]->return_date->equalTo(today()->addDays(7)));
        $this->assertTrue($items[1]->return_date->equalTo(today()->addDays(21)));
        $this->assertTrue($items[1]->book->is($second));
        $this->assertTrue($items[1]->book->category->is($second->category));
        $this->assertTrue($order->user->orders->first()->is($order));
    }

    public function test_the_same_book_cannot_appear_twice_in_one_order(): void
    {
        $item = OrderItem::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);

        OrderItem::factory()->create(['order_id' => $item->order_id, 'book_id' => $item->book_id]);
    }

    public function test_deleting_an_order_removes_its_items(): void
    {
        $item = OrderItem::factory()->create();

        $item->order->delete();

        $this->assertModelMissing($item);
    }

    public function test_order_history_survives_soft_deleting_a_book(): void
    {
        $item = OrderItem::factory()->create();

        $item->book->delete();

        $this->assertSoftDeleted($item->book);
        $this->assertNotNull($item->fresh()->book);
        $this->assertNull(Book::find($item->book_id));
    }

    public function test_a_book_cannot_be_favorited_twice_by_the_same_user(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $user->favoriteBooks()->attach($book);
        $this->assertTrue($book->favoritedBy->first()->is($user));

        $this->expectException(UniqueConstraintViolationException::class);

        $user->favoriteBooks()->attach($book);
    }

    public function test_each_reminder_type_is_stored_once_per_order_item(): void
    {
        $item = OrderItem::factory()->create();

        ReturnReminder::create(['order_item_id' => $item->id, 'type' => ReminderType::DueSoon, 'sent_at' => now()]);
        ReturnReminder::create(['order_item_id' => $item->id, 'type' => ReminderType::Overdue, 'sent_at' => now()]);
        $this->assertCount(2, $item->reminders);

        $this->expectException(UniqueConstraintViolationException::class);

        ReturnReminder::create(['order_item_id' => $item->id, 'type' => ReminderType::DueSoon, 'sent_at' => now()]);
    }
}
