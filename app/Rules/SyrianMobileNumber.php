<?php

namespace App\Rules;

use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts any notation PhoneNumber can normalize (09XXXXXXXX, +9639XXXXXXXX, ...).
 */
class SyrianMobileNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! PhoneNumber::isValid($value)) {
            $fail('validation.phone')->translate();
        }
    }
}
