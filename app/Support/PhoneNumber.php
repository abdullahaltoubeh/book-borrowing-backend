<?php

namespace App\Support;

/**
 * Normalizes Syrian mobile numbers to a single canonical format (+9639XXXXXXXX)
 * so the same number cannot be registered twice in different notations.
 *
 * Accepted inputs: 09XXXXXXXX, +9639XXXXXXXX, 009639XXXXXXXX, 9639XXXXXXXX
 * (spaces, dashes and parentheses are ignored).
 */
final class PhoneNumber
{
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/[\s\-()]/', '', $phone);

        $patterns = [
            '/^09(\d{8})$/' => '+9639$1',
            '/^\+9639(\d{8})$/' => '+9639$1',
            '/^009639(\d{8})$/' => '+9639$1',
            '/^9639(\d{8})$/' => '+9639$1',
        ];

        foreach ($patterns as $pattern => $replacement) {
            if (preg_match($pattern, $digits)) {
                return preg_replace($pattern, $replacement, $digits);
            }
        }

        return null;
    }

    public static function isValid(?string $phone): bool
    {
        return self::normalize($phone) !== null;
    }
}
