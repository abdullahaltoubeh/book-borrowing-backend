<?php

namespace App\Enums;

enum ReminderType: string
{
    use HasTranslatableLabel;

    case DueSoon = 'due_soon';
    case DueToday = 'due_today';
    case Overdue = 'overdue';

    protected static function translationGroup(): string
    {
        return 'reminder_type';
    }
}
