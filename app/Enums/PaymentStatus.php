<?php

namespace App\Enums;

enum PaymentStatus: string
{
    use HasTranslatableLabel;

    case Unpaid = 'unpaid';
    case Paid = 'paid';

    protected static function translationGroup(): string
    {
        return 'payment_status';
    }
}
