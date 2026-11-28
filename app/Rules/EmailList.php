<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** One or more email addresses separated by commas or semicolons. */
class EmailList implements ValidationRule
{
    public function __construct(private readonly int $max = 5) {}

    /** @return list<string> */
    public static function parse(?string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,;]+/', (string) $value))));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $emails = self::parse((string) $value);
        if (count($emails) > $this->max) {
            $fail("Cel mult {$this->max} adrese.");

            return;
        }
        foreach ($emails as $email) {
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $fail("Adresa „{$email}” nu este validă.");

                return;
            }
        }
    }
}
