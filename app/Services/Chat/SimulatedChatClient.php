<?php

namespace App\Services\Chat;

use App\Contracts\ChatCompletionClient;
use Illuminate\Support\Str;

/**
 * Offline stand-in for the OpenAI API, used until a real key is configured.
 *
 * It speaks the same protocol as the real model: it answers with `tool_calls`
 * (search_products, show_contact_form) and then writes a reply from the tool results.
 * The whole ChatAssistant pipeline (tool execution, product cards, lead form) therefore
 * runs exactly as it will in production; only the "thinking" is rule-based.
 */
final class SimulatedChatClient implements ChatCompletionClient
{
    /** Heated area, e.g. "120 m²", "120mp", "120 кв.м" (not "24 квт"). */
    private const AREA_PATTERN = '/(\d{2,4})\s*(?:m2|m²|mp|metri|кв(?!т)|м2|м²)/u';

    /** Standard gas boiler sizes (kW) used to round a sizing estimate. */
    private const BOILER_SIZES = [18, 24, 28, 32, 35, 42, 50];

    /** Lead type => keyword pattern (RO + RU), checked in order. */
    private const SERVICE_INTENTS = [
        'repair' => '/(repar|avari|defect|nu (mai )?(porne|func|încălz|incalz)|eroare|curge|ремонт|не работ|слома|ошибк|теч)/iu',
        'installation' => '/(instal|montaj|monta|conect|racord|установ|монтаж|подключ)/iu',
        'service' => '/(deserv|revizi|mentenan|curăț|curat|punere în func|punere in func|pornire|обслуж|чистк|запуск|ввод в эксплуат)/iu',
        'quote' => '/(ofert|deviz|calcul|proiect|смет|коммерческ|расчет|расчёт|проект)/iu',
        'consultation' => '/(sun(a|ă|ați|ati)[ -]?m|tehnician|meșter|mester|specialist|consult|перезвон|позвон|мастер|техник|специалист|консульт)/iu',
    ];

    /** Russian product words => Romanian catalogue keywords. */
    private const RU_TO_RO = [
        'котел' => 'centrala', 'котёл' => 'centrala', 'котла' => 'centrala', 'котлы' => 'centrala',
        'бойлер' => 'boiler', 'водонагреват' => 'boiler', 'радиатор' => 'radiator', 'батаре' => 'radiator',
        'насос' => 'pompa', 'кондиционер' => 'conditioner', 'термостат' => 'termostat', 'горелк' => 'arzator',
        'газ' => 'gaz', 'электр' => 'electric', 'тёплый пол' => 'podea calda', 'теплый пол' => 'podea calda',
        'расширительн' => 'vas expansiune', 'дымоход' => 'kit evacuare', 'труб' => 'teava', 'кран' => 'robinet',
        'конденсац' => 'condensare', 'настенн' => 'perete', 'напольн' => 'pardoseala',
    ];

    private const STOPWORDS = [
        'ce', 'care', 'cât', 'cat', 'cum', 'imi', 'îmi', 'mi', 'pentru', 'pt', 'de', 'la', 'cu', 'si', 'și', 'sau', 'un', 'o', 'una',
        'am', 'are', 'aveti', 'aveți', 'vreau', 'caut', 'nevoie', 'doresc', 'as', 'aș', 'dori', 'recomandati', 'recomandați',
        'buna', 'bună', 'salut', 'va', 'vă', 'rog', 'casa', 'casă', 'apartament', 'mp', 'm2', 'm²', 'metri', 'patrati', 'pătrați',
        'litri', 'litru', 'pret', 'preț', 'pana', 'până', 'sub', 'maxim', 'lei', 'mdl', 'ieftin', 'ieftină', 'bun', 'buna', 'bună',
        'potrivit', 'potrivită', 'ma', 'mă', 'intereseaza', 'interesează', 'in', 'în', 'din', 'pe', 'e', 'este', 'sunt',
    ];

    public function complete(array $messages, array $tools, array $options = []): ?array
    {
        $last = end($messages) ?: [];
        $locale = $this->locale($messages);

        return ($last['role'] ?? null) === 'tool'
            ? $this->afterTools($messages, $locale)
            : $this->onUserMessage((string) ($last['content'] ?? ''), $locale);
    }

    /* ---------------------------------------------------------------- user turn */

    private function onUserMessage(string $text, string $locale): array
    {
        $plain = mb_strtolower(trim($text));

        if ($plain === '' || preg_match('/^(salut|bun[aă]( ziua)?|hello|hi|hey|привет|здравствуйте|добрый (день|вечер))[\s!.,?]*$/u', $plain)) {
            return $this->text($this->t('greeting', $locale));
        }
        if (preg_match('/^(mul[tț]umesc|merci|mersi|спасибо|благодарю)/u', $plain)) {
            return $this->text($this->t('thanks', $locale));
        }

        foreach (self::SERVICE_INTENTS as $type => $pattern) {
            if (preg_match($pattern, $plain)) {
                return $this->toolCall('show_contact_form', ['type' => $type, 'summary' => Str::limit(trim($text), 300, '…')]);
            }
        }

        $query = $this->catalogueQuery($plain);
        if ($query['query'] === '') {
            return $this->text($this->t('clarify', $locale));
        }

        return $this->toolCall('search_products', array_filter($query, fn ($v) => $v !== null));
    }

    /** @return array{query: string, max_price: ?float} */
    private function catalogueQuery(string $text): array
    {
        $maxPrice = null;
        if (preg_match('/(?:p[aâ]n[aă] la|sub|maxim|max|до|не дороже)\s*(\d[\d\s.]*)\s*(?:lei|mdl|лей)?/u', $text, $m)) {
            $maxPrice = (float) preg_replace('/\D/', '', $m[1]) ?: null;
            $text = str_replace($m[0], ' ', $text);
        }

        $words = [];
        foreach (self::RU_TO_RO as $ru => $ro) {
            if (str_contains($text, $ru)) {
                $words[] = $ro;
            }
        }

        $area = preg_match(self::AREA_PATTERN, $text, $m) ? (int) $m[1] : null;
        if ($area) {
            $text = str_replace($m[0], ' ', $text);
            if ($words === [] && ! preg_match('/(boiler|radiator|conditioner|aer condi|podea|pompa|pompă)/u', $text)) {
                $words[] = 'centrala';
            }
            // The kW estimate is shown as advice only: as a search term it would match unrelated "18" fittings.
        }

        if (preg_match('/(\d{1,3})\s*(?:kw|квт)/u', $text, $m)) {
            $words[] = $m[1].' kw';
            $text = str_replace($m[0], ' ', $text);
        }

        // Keep Latin words that are not filler (Cyrillic text was already mapped above).
        foreach (preg_split('/[^\p{L}\p{N}]+/u', $text) as $word) {
            if (preg_match('/^[\p{Latin}\d]{2,}$/u', $word) && ! in_array($word, self::STOPWORDS, true)) {
                $words[] = $word;
            }
        }

        return ['query' => Str::of(implode(' ', array_unique($words)))->squish()->limit(80, '')->toString(), 'max_price' => $maxPrice];
    }

    /** Rule of thumb: ~1 kW per 10 m² for a typical insulated house, rounded up to a stock size. */
    private function boilerSize(int $area): int
    {
        $needed = (int) ceil($area / 10);

        return collect(self::BOILER_SIZES)->first(fn ($kw) => $kw >= $needed) ?? max(self::BOILER_SIZES);
    }

    /* ---------------------------------------------------------------- tool results */

    private function afterTools(array $messages, string $locale): array
    {
        [$name, $args, $result] = $this->lastToolExchange($messages);

        if ($name === 'show_contact_form') {
            return $this->text($this->t('form_'.($args['type'] ?? 'consultation'), $locale, ['hours' => setting_localized('working_hours', '')]));
        }

        if ($name === 'search_products') {
            $products = array_values(array_filter($result, fn ($p) => is_array($p) && isset($p['id'])));
            if ($products === []) {
                return $this->toolCall('show_contact_form', [
                    'type' => 'consultation',
                    'summary' => Str::limit($this->lastUserText($messages), 300, '…'),
                ]);
            }

            return $this->text($this->describeResults($products, $messages, $locale));
        }

        return $this->text($this->t('clarify', $locale));
    }

    private function describeResults(array $products, array $messages, string $locale): string
    {
        $inStock = array_values(array_filter($products, fn ($p) => ($p['stock'] ?? '') !== 'outofstock'));
        $pool = $inStock ?: $products;
        $popular = $pool[0];
        $cheapest = collect($pool)->filter(fn ($p) => ($p['price'] ?? 0) > 0)->sortBy('price')->first() ?? $popular;

        $lines = [];
        if (preg_match(self::AREA_PATTERN, mb_strtolower($this->lastUserText($messages)), $m)) {
            $lines[] = $this->t('sizing', $locale, ['area' => $m[1], 'kw' => $this->boilerSize((int) $m[1])]);
        }
        $lines[] = $this->t('found', $locale, ['count' => count($products)]);
        $lines[] = '• '.$this->t('popular', $locale).': '.$popular['name'].' — '.format_price($popular['price']);
        if ($cheapest['id'] !== $popular['id']) {
            $lines[] = '• '.$this->t('cheapest', $locale).': '.$cheapest['name'].' — '.format_price($cheapest['price']);
        }
        $lines[] = $this->t('follow_up', $locale);

        return implode("\n", $lines);
    }

    /** @return array{0: ?string, 1: array, 2: array} name, arguments and decoded result of the latest tool call */
    private function lastToolExchange(array $messages): array
    {
        $tool = end($messages);
        foreach (array_reverse($messages) as $m) {
            foreach ($m['tool_calls'] ?? [] as $call) {
                if ($call['id'] === ($tool['tool_call_id'] ?? null)) {
                    return [
                        $call['function']['name'],
                        json_decode($call['function']['arguments'], true) ?: [],
                        json_decode((string) $tool['content'], true) ?: [],
                    ];
                }
            }
        }

        return [null, [], []];
    }

    private function lastUserText(array $messages): string
    {
        foreach (array_reverse($messages) as $m) {
            if (($m['role'] ?? null) === 'user') {
                return (string) $m['content'];
            }
        }

        return '';
    }

    /* ---------------------------------------------------------------- helpers */

    /** Reply language: Cyrillic in the last user message wins, otherwise the session language from the system prompt. */
    private function locale(array $messages): string
    {
        if (preg_match('/\p{Cyrillic}/u', $this->lastUserText($messages))) {
            return 'ru';
        }

        return str_contains((string) ($messages[0]['content'] ?? ''), 'Reply in Russian') ? 'ru' : 'ro';
    }

    private function t(string $key, string $locale, array $replace = []): string
    {
        return __('chat_sim.'.$key, $replace, $locale);
    }

    private function text(string $content): array
    {
        return ['choices' => [['message' => ['role' => 'assistant', 'content' => $content], 'finish_reason' => 'stop']]];
    }

    private function toolCall(string $name, array $arguments): array
    {
        return ['choices' => [[
            'message' => [
                'role' => 'assistant',
                'content' => null,
                'tool_calls' => [[
                    'id' => 'call_'.Str::random(16),
                    'type' => 'function',
                    'function' => ['name' => $name, 'arguments' => json_encode($arguments, JSON_UNESCAPED_UNICODE)],
                ]],
            ],
            'finish_reason' => 'tool_calls',
        ]]];
    }
}
