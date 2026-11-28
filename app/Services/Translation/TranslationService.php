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

    /** Higher wins: an AI translation replaces a glossary one on the next run. */
    private const ENGINE_RANK = ['glossary' => 1, 'openai' => 2];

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

    /** @param  class-string<Model>  $class */
    private function fillField(string $class, string $field, string $kind, string $locale, bool $dryRun, ?Closure $progress): array
    {
        $engine = collect($this->engines)->first(fn (Translator $t) => $t->supports($kind));
        $stats = ['translated' => 0, 'skipped' => 0];
        $type = (new $class)->getMorphClass();

        $class::query()->whereNotNull($field)->orderBy('id')->chunkById(200, function ($models) use ($engine, $field, $kind, $locale, $dryRun, $type, $progress, &$stats) {
            $log = DB::table('machine_translations')->where('translatable_type', $type)->where('field', $field)
                ->where('locale', $locale)->whereIn('translatable_id', $models->modelKeys())->get()->keyBy('translatable_id');

            $todo = [];
            foreach ($models as $model) {
                $source = trim((string) $model->getTranslation($field, config('shop.default_locale'), false));
                if ($source === '') {
                    continue;
                }
                if (! $engine || ! $this->needsTranslation($model, $field, $locale, $source, $engine, $log->get($model->getKey()))) {
                    $stats['skipped'] += $engine ? 0 : 1;

                    continue;
                }
                $todo[$model->getKey()] = $source;
            }

            if (! $todo) {
                return;
            }
            $translations = $dryRun ? $todo : $engine->translate($todo, $kind, $locale);
            $stats['skipped'] += count($todo) - count($translations);

            foreach ($translations as $id => $text) {
                $stats['translated']++;
                if ($dryRun) {
                    continue;
                }
                $model = $models->firstWhere($models->first()->getKeyName(), $id);
                $model->setTranslation($field, $locale, $text);
                $model->timestamps = false;
                $model->save();
                $this->remember($type, (int) $id, $field, $locale, $engine->engine(), $todo[$id], $text);
            }
            $progress && $progress(count($todo));
        });

        return $stats;
    }

    private function needsTranslation(Model $model, string $field, string $locale, string $source, Translator $engine, ?object $log): bool
    {
        $current = trim((string) $model->getTranslation($field, $locale, false));
        if ($current === '' || $current === $source) {
            return true;
        }
        if (! $log || $log->output_hash !== sha1($current)) {
            return false; // written or edited by a person
        }

        return $log->source_hash !== sha1($source)
            || (self::ENGINE_RANK[$engine->engine()] ?? 0) > (self::ENGINE_RANK[$log->engine] ?? 0);
    }

    private function remember(string $type, int $id, string $field, string $locale, string $engine, string $source, string $output): void
    {
        DB::table('machine_translations')->updateOrInsert(
            ['translatable_type' => $type, 'translatable_id' => $id, 'field' => $field, 'locale' => $locale],
            ['engine' => $engine, 'source_hash' => sha1($source), 'output_hash' => sha1($output), 'updated_at' => now(), 'created_at' => now()],
        );
    }
}
