<?php

namespace App\Console\Commands;

use App\Enums\ReminderType;
use App\Services\ReturnReminderService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('library:send-return-reminders')]
#[Description('Notify borrowers about approaching, due and overdue return dates')]
class SendReturnReminders extends Command
{
    public function handle(ReturnReminderService $reminders): int
    {
        $sent = $reminders->sendDueReminders();

        $this->table(
            ['Reminder', 'Sent'],
            collect(ReminderType::cases())->map(fn (ReminderType $type) => [$type->value, $sent[$type->value]])->all(),
        );

        return self::SUCCESS;
    }
}
