<?php

namespace App\Services\Translation;

use App\Contracts\ChatCompletionClient;
use App\Contracts\Translator;

/**
 * Romanian → Russian through the OpenAI API. Handles every kind of text, including product
 * descriptions with HTML. Texts are sent in batches as a JSON object and returned under the same keys.
 */
final class OpenAiTranslator implements Translator
{
    /** Rough per-request budget, so long descriptions are not cut off by max_tokens. */
    private const BATCH_CHARS = 6000;

    public function __construct(private readonly ChatCompletionClient $client) {}

    public function engine(): string
    {
        return 'openai';
    }

    public function supports(string $kind): bool
    {
        return true;
    }

    public function translate(array $texts, string $kind, string $locale = 'ru'): array
    {
        $out = [];
        foreach ($this->batches($texts) as $batch) {
            $out += $this->translateBatch($batch, $kind, $locale);
        }

        return $out;
    }

    private function translateBatch(array $batch, string $kind, string $locale): array
    {
        $language = ['ru' => 'Russian', 'ro' => 'Romanian'][$locale] ?? $locale;
        $style = match ($kind) {
            self::HTML => 'The values are HTML. Keep every tag and attribute exactly; translate only the visible text.',
            self::NAME => 'The values are product names in an online catalogue. Use Russian catalogue word order (noun first, e.g. "Кран шаровой латунный").',
            default => 'The values are short labels (categories, menu items, filter values).',
        };

        $response = $this->client->complete([
            ['role' => 'system', 'content' => "You translate a heating, plumbing and air-conditioning shop in Moldova from Romanian into {$language}. {$style} "
                .'Keep brand names, model codes, sizes, units and numbers unchanged. Use standard trade terminology. '
                .'Answer with a JSON object that has exactly the same keys and the translations as values.'],
            ['role' => 'user', 'content' => json_encode($batch, JSON_UNESCAPED_UNICODE)],
        ], [], ['response_format' => ['type' => 'json_object'], 'max_tokens' => 8000, 'temperature' => 0.1]);

        $decoded = json_decode((string) ($response['choices'][0]['message']['content'] ?? ''), true);
        if (! is_array($decoded)) {
            return [];
        }

        return array_filter(
            array_intersect_key($decoded, $batch),
            fn ($value) => is_string($value) && trim($value) !== '',
        );
    }

    /** @return iterable<array<array-key, string>> */
    private function batches(array $texts): iterable
    {
        $batch = [];
        $size = 0;
        foreach ($texts as $key => $text) {
            $length = mb_strlen($text);
            if ($batch && $size + $length > self::BATCH_CHARS) {
                yield $batch;
                [$batch, $size] = [[], 0];
            }
            $batch[(string) $key] = $text;
            $size += $length;
        }
        if ($batch) {
            yield $batch;
        }
    }
}
