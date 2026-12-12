<?php

namespace App\Http\Requests\Concerns;

use App\Support\PhoneNumber;

/**
 * Rewrites the "phone" input to its canonical form before validation, so the
 * unique check and the login lookup compare like with like. Invalid numbers are
 * left untouched for the SyrianMobileNumber rule to reject.
 */
trait NormalizesPhone
{
    protected function prepareForValidation(): void
    {
        $normalized = PhoneNumber::normalize(is_string($this->input('phone')) ? $this->input('phone') : null);

        if ($normalized !== null) {
            $this->merge(['phone' => $normalized]);
        }
    }
}
