<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Several short texts, one per line (e.g. the chat's suggested questions). */
class TextLines implements ValidationRule
{
    public function __construct(private readonly int $maxLines = 8, private readonly int $maxLength = 120) {}

    /** @return list<string> */
    public static function parse(?string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $value))));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $lines = self::parse((string) $value);
        if (count($lines) > $this->maxLines) {
            $fail(__('At most :count entries.', ['count' => $this->maxLines]));

            return;
        }
        foreach ($lines as $line) {
            if (mb_strlen($line) > $this->maxLength) {
                $fail(__('Each entry can have at most :count characters.', ['count' => $this->maxLength]));

                return;
            }
        }
    }
}
