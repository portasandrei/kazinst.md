<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Moldovan / international phone number: digits, spaces, +, -, parentheses; 6–15 digits. */
final class Phone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (string) $value;
        $digits = preg_replace('/\D/', '', $value);

        if (! preg_match('/^[\d\s+\-()]+$/', $value) || strlen($digits) < 6 || strlen($digits) > 15) {
            $fail(__('validation.regex', ['attribute' => $attribute]));
        }
    }

    /** Normalised storage format: keeps leading + and digits only. */
    public static function normalize(string $value): string
    {
        $value = trim($value);

        return (str_starts_with($value, '+') ? '+' : '').preg_replace('/\D/', '', $value);
    }
}
