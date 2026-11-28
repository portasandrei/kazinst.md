<?php

namespace App\Services\Translation;

use App\Contracts\Translator;

/**
 * Offline Romanian → Russian translator for short texts (labels and product names).
 *
 * It matches phrases from resources/translations/ro-ru.php (longest first), keeps brands,
 * model codes and numbers as they are, and makes adjectives agree with the last noun
 * ("Teavă cupru" → "Труба медная", "Cot cupru" → "Отвод медный"). Rich text is left to an AI engine.
 */
final class GlossaryTranslator implements Translator
{
    private const MAX_PHRASE_WORDS = 4;

    /** Unit words are translated only right after a standalone number ("80 l"), never inside model codes ("GUD71W"). */
    private const UNITS = ['l', 'ltr', 'litri', 'litru', 'mm', 'cm', 'm', 'kw', 'w', 'v', 'mp'];

    /** @var array{exact: array, nouns: array, adj: array, words: array} */
    private array $dict;

    public function __construct(?array $dictionary = null)
    {
        $this->dict = $dictionary ?? require resource_path('translations/ro-ru.php');
    }

    public function engine(): string
    {
        return 'glossary';
    }

    public function supports(string $kind): bool
    {
        return $kind !== self::HTML;
    }

    public function translate(array $texts, string $kind, string $locale = 'ru'): array
    {
        if ($locale !== 'ru' || ! $this->supports($kind)) {
            return [];
        }

        $out = [];
        foreach ($texts as $key => $text) {
            $translated = $this->translateOne((string) $text);
            if ($translated !== null) {
                $out[$key] = $translated;
            }
        }

        return $out;
    }

    /** Null when the text has no translatable word (pure brand / model code). */
    public function translateOne(string $text): ?string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if ($text === '') {
            return null;
        }

        $exact = $this->exact($text);
        if ($exact !== null) {
            return $exact;
        }

        // Tokens: words (letters) and everything in between (numbers, spaces, punctuation).
        $parts = preg_split('/(\p{L}+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $words = [];
        foreach ($parts as $i => $part) {
            if (preg_match('/^\p{L}+$/u', $part)) {
                $words[] = $i;
            }
        }

        $gender = 'm';
        $changed = false;
        $result = $parts;
        for ($w = 0, $count = count($words); $w < $count; $w++) {
            $i = $words[$w];

            // Thread type after a size: "18x1/2 M" (male) / "F" (female).
            if (in_array($parts[$i], ['M', 'F'], true) && $i > 0 && preg_match('/\d[\s×x\/"]*$/u', $parts[$i - 1])) {
                $result[$i] = $parts[$i] === 'M' ? 'НР' : 'ВР';
                $changed = true;

                continue;
            }

            if (in_array(self::normalize($parts[$i]), self::UNITS, true) && ! $this->followsStandaloneNumber($parts, $i)) {
                continue;
            }

            [$length, $type, $value] = $this->match($parts, $words, $w);
            if ($length === 0) {
                continue; // unknown word: brand, model, code
            }

            $source = implode('', array_slice($parts, $i, $words[$w + $length - 1] - $i + 1));
            $ru = match ($type) {
                'noun' => $value[0],
                'adj' => $this->agree($value, $gender),
                default => $value,
            };
            if ($type === 'noun') {
                $gender = $value[1];
            }

            $result[$i] = $this->matchCase($source, $ru);
            for ($k = $i + 1; $k <= $words[$w + $length - 1]; $k++) {
                $result[$k] = '';
            }
            $w += $length - 1;
            $changed = true;
        }

        if (! $changed) {
            return null;
        }

        $out = preg_replace(['/\s{2,}/u', '/\s+([,.)])/u', '/\(\s+/u'], [' ', '$1', '('], trim(implode('', $result)));

        return $this->ucfirst($out);
    }

    /** Whole-string match, also for "<number> litri" / "<number> mm" style filter values. */
    private function exact(string $text): ?string
    {
        $key = self::normalize($text);
        if (isset($this->dict['exact'][$key])) {
            return $this->dict['exact'][$key];
        }
        if (preg_match('/^([\d.,]+)\s*(litri|litru|l)$/u', $key, $m)) {
            return $m[1].' л';
        }
        if (preg_match('/^([\d.,]+)\s*(mm|cm|kw|w|mp)$/u', $key, $m)) {
            return $m[1].' '.['mm' => 'мм', 'cm' => 'см', 'kw' => 'кВт', 'w' => 'Вт', 'mp' => 'м²'][$m[2]];
        }

        return null;
    }

    /** @return array{0: int, 1: ?string, 2: mixed} words consumed, entry type, entry value */
    private function match(array $parts, array $words, int $w): array
    {
        for ($len = min(self::MAX_PHRASE_WORDS, count($words) - $w); $len >= 1; $len--) {
            $phrase = [];
            for ($k = 0; $k < $len; $k++) {
                // Only join words separated by plain spaces or hyphens.
                if ($k > 0 && ! preg_match('/^[\s-]+$/u', $parts[$words[$w + $k] - 1] ?? 'x')) {
                    continue 2;
                }
                $phrase[] = self::normalize($parts[$words[$w + $k]]);
            }
            $key = implode(' ', $phrase);
            foreach (['nouns' => 'noun', 'adj' => 'adj', 'words' => 'word'] as $section => $type) {
                if (array_key_exists($key, $this->dict[$section])) {
                    return [$len, $type, $this->dict[$section][$key]];
                }
            }
        }

        return [0, null, null];
    }

    private function followsStandaloneNumber(array $parts, int $i): bool
    {
        $before = $parts[$i - 1] ?? '';
        if (! preg_match('/^(\s*[\d.,]+\s*)$/u', $before) && ! preg_match('/[\s(]([\d.,]+)\s*$/u', $before)) {
            return false;
        }

        // The number part must not be glued to a word on its left ("Alpha2 L", "D20mm").
        return ! (preg_match('/^\d/u', $before) && $i >= 2 && preg_match('/\p{L}$/u', $parts[$i - 2]));
    }

    /** Russian adjective in the gender of the noun: m (base), f, n or plural. */
    private function agree(string $masculine, string $gender): string
    {
        if ($gender === 'm' || ! preg_match('/^(.*?)(\S+)$/u', $masculine, $m)) {
            return $masculine;
        }
        [$prefix, $word] = [$m[1], $m[2]];
        $stem = mb_substr($word, 0, -2);
        $ending = mb_substr($word, -2);
        $last = mb_substr($stem, -1);
        $soft = $ending === 'ий' && str_ends_with($stem, 'н') && ! in_array($word, ['длинный'], true);
        $hushing = in_array($last, ['ж', 'ш', 'щ', 'ч'], true);
        $velar = in_array($last, ['г', 'к', 'х'], true);

        if (! in_array($ending, ['ый', 'ий', 'ой'], true)) {
            return $masculine;
        }

        $forms = match (true) {
            $soft => ['f' => 'яя', 'n' => 'ее', 'p' => 'ие'],
            $hushing => ['f' => 'ая', 'n' => $ending === 'ой' ? 'ое' : 'ее', 'p' => 'ие'],
            $velar => ['f' => 'ая', 'n' => 'ое', 'p' => 'ие'],
            default => ['f' => 'ая', 'n' => 'ое', 'p' => 'ые'],
        };

        return $prefix.$stem.$forms[$gender];
    }

    /** "BOILER" → "БОЙЛЕР"; otherwise the dictionary casing. */
    private function matchCase(string $source, string $ru): string
    {
        $letters = preg_replace('/[^\p{L}]/u', '', $source);
        if (mb_strlen($letters) > 1 && mb_strtoupper($letters) === $letters) {
            return mb_strtoupper($ru);
        }

        return $ru;
    }

    private function ucfirst(string $text): string
    {
        return mb_strtoupper(mb_substr($text, 0, 1)).mb_substr($text, 1);
    }

    public static function normalize(string $text): string
    {
        $text = mb_strtolower(trim($text));

        return strtr($text, ['ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't', '×' => 'x']);
    }
}
