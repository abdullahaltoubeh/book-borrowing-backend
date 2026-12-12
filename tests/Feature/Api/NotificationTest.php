<?php

namespace Tests\Feature\Api;

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderStatusChangedNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_every_owner_account_is_notified_of_a_new_order(): void
    {
        [$owner, $secondOwner] = User::factory()->admin()->count(2)->create();
        $book = Book::factory()->create(['quantity' => 5]);
        $borrower = $this->actingAsBorrower();
        Notification::fake();

        $this->postJson(route('v1.orders.store'), $this->orderPayload($book))->assertCreated();

        Notification::assertSentTo([$owner, $secondOwner], NewOrderNotification::class,
            fn (NewOrderNotification $n) => $n->order->is(Order::sole()) && $n->order->user->is($borrower));
        Notification::assertNotSentTo($borrower, NewOrderNotification::class);
    }

    public function test_no_notification_is_sent_when_the_order_is_rejected(): void
    {
        User::factory()->admin()->create();
        $book = Book::factory()->outOfStock()->create();
        $this->actingAsBorrower();
        Notification::fake();

        $this->postJson(route('v1.orders.store'), $this->orderPayload($book))->assertUnprocessable();

        Notification::assertNothingSent();
    }

    public function test_borrower_is_notified_when_the_owner_changes_the_order_status(): void
    {
        $order = OrderItem::factory()->create()->order;
        $this->actingAsAdmin();
        Notification::fake();

        $this->patchJson(route('v1.admin.orders.status', $order), ['status' => 'sent'])->assertOk();

        Notification::assertSentTo($order->user, OrderStatusChangedNotification::class,
            fn (OrderStatusChangedNotification $n) => $n->order->status->value === 'sent');
    }

    public function test_failed_status_change_sends_nothing(): void
    {
        $order = Order::factory()->received()->create();
        $this->actingAsAdmin();
        Notification::fake();

        $this->patchJson(route('v1.admin.orders.status', $order), ['status' => 'sent'])->assertConflict();

        Notification::assertNothingSent();
    }

    public function test_borrower_confirming_receipt_is_not_notified_of_their_own_action(): void
    {
        $borrower = $this->actingAsBorrower();
        $order = Order::factory()->for($borrower)->sent()->create();
        Notification::fake();

        $this->patchJson(route('v1.orders.confirm-receipt', $order))->assertOk();

        Notification::assertNothingSent();
    }

    public function test_owner_reads_the_new_order_notification_in_the_requested_language(): void
    {
        $owner = User::factory()->admin()->create();
        $book = Book::factory()->create(['quantity' => 5]);
        $this->actingAsBorrower(User::factory()->create(['name' => 'Rami']));
        $this->postJson(route('v1.orders.store'), $this->orderPayload($book))->assertCreated();
        $orderNumber = Order::sole()->order_number;
        $this->actingAsBorrower($owner);

        $this->withHeader('Accept-Language', 'en')
            ->getJson(route('v1.notifications.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kind', 'new_order')
            ->assertJsonPath('data.0.title', 'New borrowing order')
            ->assertJsonPath('data.0.body', "Rami submitted a new borrowing order {$orderNumber} with 1 book(s).")
            ->assertJsonPath('data.0.data.order_id', Order::sole()->id)
            ->assertJsonPath('data.0.is_read', false);

        $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('v1.notifications.index'))
            ->assertJsonPath('data.0.title', 'طلب استعارة جديد');
    }

    public function test_status_label_in_the_notification_follows_the_reader_language(): void
    {
        $order = OrderItem::factory()->create()->order;
        $this->actingAsAdmin();
        $this->patchJson(route('v1.admin.orders.status', $order), ['status' => 'sent'])->assertOk();
        $this->actingAsBorrower($order->user);

        $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('v1.notifications.index'))
            ->assertJsonPath('data.0.body', "تم تغيير حالة طلبك رقم {$order->order_number} إلى \"تم الإرسال\".");

        $this->withHeader('Accept-Language', 'en')
            ->getJson(route('v1.notifications.index'))
            ->assertJsonPath('data.0.body', "Your order {$order->order_number} is now \"Sent\".");
    }

    public function test_user_counts_and_marks_notifications_as_read(): void
    {
        $order = Order::factory()->create();
        $order->user->notify(new OrderStatusChangedNotification($order));
        $order->user->notify(new OrderStatusChangedNotification($order));
        $this->actingAsBorrower($order->user);

        $this->getJson(route('v1.notifications.unread-count'))->assertJsonPath('data.unread_count', 2);

        $id = $order->user->notifications()->first()->id;
        $this->patchJson(route('v1.notifications.read', $id))->assertOk()->assertJsonPath('data.is_read', true);
        $this->getJson(route('v1.notifications.unread-count'))->assertJsonPath('data.unread_count', 1);
        $this->getJson(route('v1.notifications.index', ['unread_only' => 1]))->assertJsonCount(1, 'data');

        $this->patchJson(route('v1.notifications.read-all'))->assertOk();
        $this->getJson(route('v1.notifications.unread-count'))->assertJsonPath('data.unread_count', 0);
    }

    public function test_user_cannot_read_or_mark_another_users_notification(): void
    {
        $order = Order::factory()->create();
        $order->user->notify(new OrderStatusChangedNotification($order));
        $foreignId = $order->user->notifications()->first()->id;
        $this->actingAsBorrower();

        $this->getJson(route('v1.notifications.index'))->assertJsonCount(0, 'data');
        $this->patchJson(route('v1.notifications.read', $foreignId))->assertNotFound();

        $this->assertNull($order->user->notifications()->first()->read_at);
    }

    /**
     * @return array<string, mixed>
     */
    private function orderPayload(Book $book): array
    {
        return [
            'items' => [['book_id' => $book->id, 'quantity' => 1, 'return_date' => today()->addWeek()->toDateString()]],
            'delivery_address' => 'Mezzeh',
            'delivery_city' => 'Damascus',
            'payment_method' => 'cash_on_delivery',
        ];
    }
}
