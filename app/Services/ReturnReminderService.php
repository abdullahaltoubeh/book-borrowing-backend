<?php

namespace App\Services;

use App\Enums\ReminderType;
use App\Models\OrderItem;
use App\Models\ReturnReminder;
use App\Notifications\ReturnReminderNotification;
use Illuminate\Support\Carbon;

/**
 * Sends return-date reminders for books currently held by borrowers
 * (order sent/received, item not returned yet).
 *
 * For each book at most one reminder of each type is ever sent:
 *   due_soon  - 1..N days before the return date (N = library.reminder_days_before)
 *   due_today - on the return date
 *   overdue   - the first run after the return date passed
 *
 * De-duplication is enforced by the database: the reminder row is inserted
 * first with INSERT IGNORE against UNIQUE(order_item_id, type), and the
 * notification is only sent when that insert actually created the row. Two
 * overlapping runs therefore cannot notify twice.
 */
class ReturnReminderService
{
    private const CHUNK_SIZE = 200;

    /**
     * @return array<string, int> number of reminders sent per type
     */
    public function sendDueReminders(): array
    {
        $today = today();
        $sent = array_fill_keys(ReminderType::values(), 0);

        OrderItem::query()
            ->currentlyBorrowed()
            ->whereDate('return_date', '<=', $today->copy()->addDays(config('library.reminder_days_before')))
            ->with(['order.user', 'book'])
            ->chunkById(self::CHUNK_SIZE, function ($items) use ($today, &$sent): void {
                foreach ($items as $item) {
                    $type = $this->dueReminderType($item, $today);

                    if ($type !== null && $this->claim($item, $type)) {
                        $item->order->user->notify(new ReturnReminderNotification($item, $type));
                        $sent[$type->value]++;
                    }
                }
            });

        return $sent;
    }

    private function dueReminderType(OrderItem $item, Carbon $today): ?ReminderType
    {
        $daysLeft = (int) $today->diffInDays($item->return_date, false);

        return match (true) {
            $daysLeft < 0 => ReminderType::Overdue,
            $daysLeft === 0 => ReminderType::DueToday,
            $daysLeft <= config('library.reminder_days_before') => ReminderType::DueSoon,
            default => null,
        };
    }

    /**
     * Atomically records the reminder; false when it was already sent.
     */
    private function claim(OrderItem $item, ReminderType $type): bool
    {
        return ReturnReminder::query()->insertOrIgnore([
            'order_item_id' => $item->id,
            'type' => $type->value,
            'sent_at' => now(),
        ]) === 1;
    }
}
