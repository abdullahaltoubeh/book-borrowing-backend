<?php

namespace App\Enums;

enum UserRole: string
{
    use HasTranslatableLabel;

    case Admin = 'admin';
    case Borrower = 'borrower';

    protected static function translationGroup(): string
    {
        return 'user_role';
    }
}
