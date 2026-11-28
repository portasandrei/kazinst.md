<?php

namespace App\Services\Translation;

use App\Contracts\Translator;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Product;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Fills missing translations of shop content with the best available engine.
 *
 * A field is (re)translated when the target locale is empty, is a copy of the Romanian text,
 * or holds an earlier machine translation whose source changed or that a better engine can replace.
 * Text a person has edited is never overwritten (detected through the stored output hash).
 */
final class TranslationService
{
    /** model class => [field => kind] */
    public const TARGETS = [
        'categories' => [Category::class, ['name' => Translator::LABEL, 'description' => Translator::HTML]],
        'menus' => [MenuItem::class, ['label' => Translator::LABEL]],
        'attributes' => [Attribute::class, ['name' => Translator::LABEL]],
        'values' => [AttributeValue::class, ['value' => Translator::LABEL]],
        'pages' => [Page::class, ['title' => Translator::LABEL, 'excerpt' => Translator::HTML, 'content' => Translator::HTML]],
        'products' => [Product::class, ['name' => Translator::NAME, 'short_description' => Translator::HTML, 'description' => Translator::HTML]],
    ];

    /** Higher wins: an AI translation replaces a glossary one; the reviewed memory replaces both. */
    private const ENGINE_RANK = ['glossary' => 1, 'openai' => 2, 'memory' => 3];

    /** Unicode script a real translation into the locale must contain. */
    private const SCRIPTS = ['ru' => 'Cyrillic'];

    /** @param  list<Translator>  $engines  in order of preference */
    public function __construct(private readonly array $engines) {}

    /**
     * @param  list<string>  $only  keys of TARGETS
     * @return array<string, array{translated: int, skipped: int}> per "target.field"
     */
    public function fill(string $locale, array $only = [], bool $dryRun = false, ?Closure $progress = null): array
    {
        $report = [];
        foreach (self::TARGETS as $target => [$class, $fields]) {
            if ($only && ! in_array($target, $only, true)) {
                continue;
            }
            foreach ($fields as $field => $kind) {
                $report["{$target}.{$field}"] = $this->fillField($class, $field, $kind, $locale, $dryRun, $progress);
            }
        }

        if (! $dryRun) {
            Category::flushTree();
            Cache::flush();
        }

        return $report;
    }

    /**
     * Each text goes to the engines in order of preference; what one engine cannot translate falls through
     * to the next, but only to an engine that outranks the one that produced the current translation.
     *
     * @param  class-string<Model>  $class
     */
    private function fillField(string $class, string $field, string $kind, string $locale, bool $dryRun, ?Closure $progress): array
    {
        $chain = array_values(array_filter($this->engines, fn (Translator $t) => $t->supports($kind)));
        $best = $chain ? max(array_map(fn (Translator $t) => self::rank($t->engine()), $chain)) : 0;
        $stats = ['translated' => 0, 'skipped' => 0];
        $type = (new $class)->getMorphClass();

        $class::query()->whereNotNull($field)->orderBy('id')->chunkById(200, function ($models) use ($chain, $best, $field, $locale, $kind, $dryRun, $type, $progress, &$stats) {
            $log = DB::table('machine_translations')->where('translatable_type', $type)->where('field', $field)
                ->where('locale', $locale)->whereIn('translatable_id', $models->modelKeys())->get()->keyBy('translatable_id');

            /** @var array<int|string, array{0: string, 1: int}> $pending id => [source, rank to beat] */
            $pending = [];
            foreach ($models as $model) {
                $source = trim((string) $model->getTranslation($field, config('shop.default_locale'), false));
                if ($source === '') {
                    continue;
                }
                $floor = $this->rankToBeat($model, $field, $locale, $source, $log->get($model->getKey()));
                if ($floor !== null && $floor < $best) {
                    $pending[$model->getKey()] = [$source, $floor];
                } elseif ($floor === 0) {
                    $stats['skipped']++; // no engine for this kind
                }
            }
            if (! $pending) {
                return;
            }
            $attempted = count($pending);

            foreach ($chain as $engine) {
                $rank = self::rank($engine->engine());
                $batch = array_map(fn ($p) => $p[0], array_filter($pending, fn ($p) => $rank > $p[1]));
                if (! $batch) {
                    continue;
                }
                if ($dryRun) {
                    $stats['translated'] += count($batch);
                    $pending = array_diff_key($pending, $batch);

                    break;
                }

                foreach ($engine->translate($batch, $kind, $locale) as $id => $text) {
                    if (trim($text) === $batch[$id]) {
                        continue; // nothing to translate (a brand or code); saving it would only repeat on every run
                    }
                    $model = $models->firstWhere($models->first()->getKeyName(), $id);
                    $model->setTranslation($field, $locale, $text);
                    $model->timestamps = false;
                    $model->save();
                    $this->remember($type, (int) $id, $field, $locale, $engine->engine(), $batch[$id], $text);
                    unset($pending[$id]);
                    $stats['translated']++;
                }
            }

            // Only texts that are still untranslated count as "left"; an older machine translation that could not be upgraded stays.
            $stats['skipped'] += count(array_filter($pending, fn ($p) => $p[1] === 0));
            $progress && $progress($attempted);
        });

        return $stats;
    }

    /** Rank an engine must beat to (re)translate the field: 0 for missing or stale text, null when a person wrote it. */
    private function rankToBeat(Model $model, string $field, string $locale, string $source, ?object $log): ?int
    {
        $current = trim((string) $model->getTranslation($field, $locale, false));
        if ($current === '' || $current === $source || $this->isUntranslated($current, $locale)) {
            return 0;
        }
        if (! $log || $log->output_hash !== sha1($current)) {
            return null; // written or edited by a person
        }

        return $log->source_hash !== sha1($source) ? 0 : self::rank($log->engine);
    }

    /**
     * Text in a locale with its own script that has words but not one letter of that script
     * is Romanian left behind by the WordPress import (often of a different product), not a translation.
     */
    private function isUntranslated(string $text, string $locale): bool
    {
        $script = self::SCRIPTS[$locale] ?? null;
        $plain = strip_tags($text);

        return $script !== null && ! preg_match('/\p{'.$script.'}/u', $plain) && preg_match('/\p{Ll}{3}/u', $plain) === 1;
    }

    private static function rank(string $engine): int
    {
        return self::ENGINE_RANK[$engine] ?? 0;
    }

    private function remember(string $type, int $id, string $field, string $locale, string $engine, string $source, string $output): void
    {
        DB::table('machine_translations')->updateOrInsert(
            ['translatable_type' => $type, 'translatable_id' => $id, 'field' => $field, 'locale' => $locale],
            ['engine' => $engine, 'source_hash' => sha1($source), 'output_hash' => sha1($output), 'updated_at' => now(), 'created_at' => now()],
        );
    }
}
