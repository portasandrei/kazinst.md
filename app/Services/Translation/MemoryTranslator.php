<?php

namespace App\Services\Translation;

use App\Contracts\Translator;

/**
 * Translates rich text (HTML) from a reviewed translation memory (resources/translations/memory/{locale}.json).
 *
 * Labels and product names are left to the glossary, whose dictionary is tuned for them (gender agreement, units).
 * HTML is translated text node by text node, so markup, tables and links stay exactly as they are.
 * A text is translated only when every text node is in the memory or needs no translation
 * (numbers, model codes, links); otherwise it is left for the next engine.
 */
final class MemoryTranslator implements Translator
{
    /** Text nodes that stay as they are: no word of two letters, or only capitals, digits and symbols (brands, codes), or a URL. */
    private const KEEP = '~^(?:[^\p{L}]*|[^\p{L}]*\p{L}[^\p{L}]*|https?://\S+|[\p{Lu}\d\s.,\-/+()×x"”*:]+)$~u';

    /** @var array<string, array<string, string>> locale => normalized Romanian => translation */
    private array $memory = [];

    /** @param  array<string, array<string, string>>|null  $memory  locale => [Romanian => translation] */
    public function __construct(?array $memory = null, private readonly ?string $directory = null)
    {
        foreach ($memory ?? [] as $locale => $entries) {
            $this->memory[$locale] = $this->index($entries);
        }
    }

    public function engine(): string
    {
        return 'memory';
    }

    public function supports(string $kind): bool
    {
        return $kind === self::HTML;
    }

    public function translate(array $texts, string $kind, string $locale = 'ru'): array
    {
        $memory = $this->load($locale);
        if (! $memory) {
            return [];
        }

        $out = [];
        foreach ($texts as $key => $text) {
            $translated = $this->supports($kind) ? $this->html((string) $text, $memory) : null;
            // A text that needs no translation (only brands, codes or Latin placeholder text) is not a translation.
            if ($translated !== null && $translated !== self::collapse((string) $text)) {
                $out[$key] = $translated;
            }
        }

        return $out;
    }

    /** @param  array<string, string>  $memory */
    private function html(string $html, array $memory): ?string
    {
        $missing = false;
        $result = preg_replace_callback('/(?<=>|^)[^<]+/u', function (array $m) use ($memory, &$missing) {
            $raw = $m[0];
            $text = self::normalize(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if (! isset($memory[$text])) {
                // Numbers, codes and links need no entry; any other text without one blocks the whole document.
                $missing = $missing || ($text !== '' && ! preg_match(self::KEEP, $text));

                return $raw;
            }
            preg_match('/^\s*/u', $raw, $lead);
            preg_match('/\s*$/u', $raw, $trail);

            return $lead[0].htmlspecialchars($memory[$text], ENT_NOQUOTES, 'UTF-8', false).$trail[0];
        }, $html);

        if ($missing || $result === null) {
            return null;
        }

        return self::collapse($result);
    }

    /** Collapses the blank lines and indentation left over from the WordPress page builder. */
    private static function collapse(string $html): string
    {
        return trim(preg_replace(['/[ \t]*\n\s*/u', '/[ \t]{2,}/u'], ["\n", ' '], $html));
    }

    /** @return array<string, string> */
    private function load(string $locale): array
    {
        if (! isset($this->memory[$locale])) {
            $file = ($this->directory ?? resource_path('translations/memory')).DIRECTORY_SEPARATOR.$locale.'.json';
            $entries = is_file($file) ? json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR) : [];
            $this->memory[$locale] = $this->index($entries);
        }

        return $this->memory[$locale];
    }

    /** @param  array<string, string>  $entries */
    private function index(array $entries): array
    {
        $index = [];
        foreach ($entries as $source => $translation) {
            $index[self::normalize((string) $source)] = (string) $translation;
        }

        return $index;
    }

    private static function normalize(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}
