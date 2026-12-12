<?php

namespace Tests\Feature;

use App\Enums\ReminderType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Notifications\ReturnReminderNotification;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ReturnReminderTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['library.reminder_days_before' => 3]);
        $this->travelTo('2026-12-12 09:00:00');
    }

    #[TestWith([3, ReminderType::DueSoon])]
    #[TestWith([1, ReminderType::DueSoon])]
    #[TestWith([0, ReminderType::DueToday])]
    #[TestWith([-2, ReminderType::Overdue])]
    public function test_the_right_reminder_is_sent_for_the_remaining_time(int $daysLeft, ReminderType $expected): void
    {
        Notification::fake();
        $item = $this->borrowedItem($daysLeft);

        $this->artisan('library:send-return-reminders')->assertSuccessful();

        Notification::assertSentTo($item->order->user, ReturnReminderNotification::class,
            fn (ReturnReminderNotification $n) => $n->type === $expected && $n->item->is($item));
        Notification::assertSentTimes(ReturnReminderNotification::class, 1);
    }

    public function test_books_far_from_their_return_date_are_not_reminded(): void
    {
        Notification::fake();
        $this->borrowedItem(4);

        $this->artisan('library:send-return-reminders')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_books_not_yet_sent_or_already_returned_are_not_reminded(): void
    {
        Notification::fake();
        OrderItem::factory()->create(['return_date' => today()]);
        $this->borrowedItem(0)->forceFill(['returned_at' => now()])->save();

        $this->artisan('library:send-return-reminders')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_running_the_job_again_does_not_repeat_a_reminder(): void
    {
        Notification::fake();
        $this->borrowedItem(2);

        $this->artisan('library:send-return-reminders');
        $this->artisan('library:send-return-reminders');
        $this->travel(1)->day();
        $this->artisan('library:send-return-reminders');

        Notification::assertSentTimes(ReturnReminderNotification::class, 1);
    }

    public function test_one_book_gets_each_reminder_once_over_its_lifetime(): void
    {
        Notification::fake();
        $item = $this->borrowedItem(3);

        foreach (range(0, 6) as $day) {
            $this->artisan('library:send-return-reminders');
            $this->travel(1)->day();
        }

        $this->assertEqualsCanonicalizing(
            ['due_soon', 'due_today', 'overdue'],
            $item->reminders()->pluck('type')->map->value->all(),
        );
        Notification::assertSentTimes(ReturnReminderNotification::class, 3);
    }

    public function test_each_book_of_an_order_is_reminded_by_its_own_return_date(): void
    {
        Notification::fake();
        $order = Order::factory()->sent()->create();
        $dueToday = OrderItem::factory()->for($order)->create(['return_date' => today()]);
        $dueLater = OrderItem::factory()->for($order)->create(['return_date' => today()->addDays(10)]);

        $this->artisan('library:send-return-reminders');

        Notification::assertSentTo($order->user, ReturnReminderNotification::class, fn ($n) => $n->item->is($dueToday));
        Notification::assertNotSentTo($order->user, ReturnReminderNotification::class, fn ($n) => $n->item->is($dueLater));
    }

    public function test_borrower_reads_the_remaining_days_in_their_language(): void
    {
        $item = $this->borrowedItem(2);
        $item->book->update(['title' => 'Sapiens']);

        $this->artisan('library:send-return-reminders');
        $this->actingAsBorrower($item->order->user);

        $this->withHeader('Accept-Language', 'en')
            ->getJson(route('v1.notifications.index'))
            ->assertJsonPath('data.0.kind', 'return_due_soon')
            ->assertJsonPath('data.0.body', '2 day(s) left to return "Sapiens". Return date: 2026-12-14.')
            ->assertJsonPath('data.0.data.order_item_id', $item->id);

        $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('v1.notifications.index'))
            ->assertJsonPath('data.0.body', 'تبقى 2 يوم لإرجاع كتاب «Sapiens». موعد الإرجاع: 2026-12-14.');
    }

    public function test_overdue_reminder_reports_days_late(): void
    {
        $item = $this->borrowedItem(-3);
        $this->artisan('library:send-return-reminders');
        $this->actingAsBorrower($item->order->user);

        $this->withHeader('Accept-Language', 'en')
            ->getJson(route('v1.notifications.index'))
            ->assertJsonPath('data.0.kind', 'return_overdue')
            ->assertJsonPath('data.0.data.days', 3);
    }

    public function test_the_reminder_command_is_scheduled_daily(): void
    {
        $event = collect($this->app->make(Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command, 'library:send-return-reminders'));

        $this->assertNotNull($event);
        $this->assertSame('0 9 * * *', $event->expression);
    }

    private function borrowedItem(int $daysLeft): OrderItem
    {
        return OrderItem::factory()
            ->for(Order::factory()->sent())
            ->create(['return_date' => today()->addDays($daysLeft)]);
    }
}
