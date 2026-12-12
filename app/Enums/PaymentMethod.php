<?php

namespace App\Enums;

/**
 * How the borrower intends to pay. No card data is ever stored;
 * the optional payment reference holds a transfer / wallet transaction number.
 */
enum PaymentMethod: string
{
    use HasTranslatableLabel;

    case CashOnDelivery = 'cash_on_delivery';
    case BankTransfer = 'bank_transfer';
    case EWallet = 'e_wallet';

    protected static function translationGroup(): string
    {
        return 'payment_method';
    }

    public function requiresReference(): bool
    {
        return $this !== self::CashOnDelivery;
    }
}
