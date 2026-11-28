<?php

namespace App\Console\Commands;

use App\Contracts\Translator;
use App\Services\Chat\OpenAiClient;
use App\Services\Translation\GlossaryTranslator;
use App\Services\Translation\MemoryTranslator;
use App\Services\Translation\OpenAiTranslator;
use App\Services\Translation\TranslationService;
use Illuminate\Console\Command;

/**
 * Fills missing Russian (or other) translations of the catalogue.
 *
 *   php artisan kazinst:translate                      # memory → OpenAI (when OPENAI_API_KEY is set) → glossary
 *   php artisan kazinst:translate --engine=memory      # offline: reviewed texts from resources/translations/memory/{locale}.json
 *   php artisan kazinst:translate --engine=glossary    # offline: categories, filters, menus, product names
 *   php artisan kazinst:translate --only=products --dry-run
 *
 * Safe to re-run: edited translations are kept; a text one engine cannot translate falls through to the next,
 * and glossary results are upgraded once a better engine can translate them.
 */
class TranslateContent extends Command
{
    protected $signature = 'kazinst:translate
        {--locale=ru : Target locale}
        {--engine=auto : auto | memory | openai | glossary}
        {--only= : Comma-separated targets: '.'categories,menus,attributes,values,pages,products}
        {--dry-run : Count what would be translated without saving}';

    protected $description = 'Translate catalogue content (names, filters, descriptions) into another locale';

    public function handle(): int
    {
        $locale = (string) $this->option('locale');
        if ($locale === config('shop.default_locale') || ! in_array($locale, config('shop.locales'), true)) {
            $this->error("Unsupported target locale: {$locale}");

            return self::INVALID;
        }

        $engines = $this->engines((string) $this->option('engine'));
        if (! $engines) {
            $this->error('The OpenAI engine needs OPENAI_API_KEY in .env.');

            return self::FAILURE;
        }
        $this->info('Engines: '.implode(' → ', array_map(fn ($e) => $e->engine(), $engines)).($this->option('dry-run') ? ' (dry run)' : ''));

        $only = array_filter(array_map('trim', explode(',', (string) $this->option('only'))));
        $unknown = array_diff($only, array_keys(TranslationService::TARGETS));
        if ($unknown) {
            $this->error('Unknown target(s): '.implode(', ', $unknown));

            return self::INVALID;
        }

        $report = (new TranslationService($engines))->fill($locale, $only, (bool) $this->option('dry-run'),
            fn (int $n) => $this->output->write(str_repeat('.', max(1, intdiv($n, 50)))));
        $this->newLine();

        $this->table(['Field', 'Translated', 'Left as Romanian'], collect($report)->map(fn ($r, $k) => [$k, $r['translated'], $r['skipped']])->values()->all());
        if (collect($report)->sum('skipped') > 0 && ! config('shop.openai.key')) {
            $this->warn('Texts missing from the translation memory that the glossary cannot handle stay in Romanian. Add them to resources/translations/memory/'.$locale.'.json, or add OPENAI_API_KEY, and run this command again.');
        }

        return self::SUCCESS;
    }

    /** @return list<Translator> */
    private function engines(string $engine): array
    {
        $key = (string) config('shop.openai.key');
        $openAi = $key ? new OpenAiTranslator(new OpenAiClient($key, config('shop.openai.base_url'), config('shop.openai.model'), 120, 8000)) : null;

        return array_values(array_filter(match ($engine) {
            'memory' => [new MemoryTranslator],
            'openai' => [$openAi],
            'glossary' => [new GlossaryTranslator],
            default => [new MemoryTranslator, $openAi, new GlossaryTranslator],
        }));
    }
}
