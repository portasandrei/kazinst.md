<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Support\SeoContent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Removes duplicate spec lists from product short descriptions.
 *
 * The WooCommerce data often has the spec list twice: as lines in the short description and as a table in
 * the description, and some short-description lists were copied from another model (e.g. "Beretta City 24 kW"
 * listing 25 kW / 250 m² from a Ciao 25C). For each product with both, the list that agrees with the product
 * (power in the name, brand tag, condensing in the name) is kept as the description table; the short
 * description list is removed. On a tie the description table wins. Also fixes the "Gulgaria" typo.
 *
 *   php artisan kazinst:fix-spec-tables --dry-run
 *   php artisan kazinst:fix-spec-tables
 */
class FixSpecTables extends Command
{
    protected $signature = 'kazinst:fix-spec-tables {--dry-run : List the changes without saving}';

    protected $description = 'Remove duplicate or contradicting spec lists from product short descriptions';

    private const TYPOS = ['Gulgaria' => 'Bulgaria', 'Гулгария' => 'Болгария'];

    /** @var array<string, list<string>> known spec keys per locale (from description tables) */
    private array $keys = [];

    public function handle(): int
    {
        $products = Product::with('attributeValues.attribute')->get();
        $this->collectKeys($products);

        $fixed = 0;
        foreach ($products as $p) {
            $changes = [];
            $useShort = null; // decided on the default locale, applied to all

            foreach (config('shop.locales') as $locale) {
                $short = (string) $p->getTranslation('short_description', $locale, false);
                $desc = (string) $p->getTranslation('description', $locale, false);
                $newShort = $this->fixTypos($short);
                $newDesc = $this->fixTypos($desc);

                $shortSpecs = $this->specList($newShort, $locale);
                $descSpecs = $this->tableSpecs($newDesc);
                if ($shortSpecs && count($descSpecs) >= 4) {
                    $useShort ??= $this->score($p, $shortSpecs) > $this->score($p, $descSpecs);
                    if ($useShort) {
                        $newDesc = $this->replaceTable($newDesc, $shortSpecs);
                    }
                    $newShort = '';
                    $changes[] = "{$locale}: ".($useShort ? 'short-description specs kept as the table, ' : '').'short-description list removed';
                }

                if ($newShort !== $short) {
                    $p->setTranslation('short_description', $locale, $newShort);
                }
                if ($newDesc !== $desc) {
                    $p->setTranslation('description', $locale, $newDesc);
                    if ($newShort === $short && ! $changes) {
                        $changes[] = "{$locale}: typo fixed";
                    }
                }
            }

            if ($type = $this->fixBoilerType($p)) {
                $changes[] = $type;
            }

            if ($p->isDirty() || $type) {
                $fixed++;
                $this->line("#{$p->id} {$p->getTranslation('name', 'ro')}: ".implode('; ', array_unique($changes) ?: ['typo fixed']));
                if (! $this->option('dry-run')) {
                    $p->saveQuietly();
                }
            }
        }

        if (! $this->option('dry-run') && $fixed) {
            Cache::forget('sitemap.xml');
            \App\Models\Category::flushTree();
            SeoContent::flush();
        }
        $this->info(($this->option('dry-run') ? 'Would fix ' : 'Fixed ').$fixed.' products.');

        return self::SUCCESS;
    }

    /** Keys that appear as the first cell of description table rows, per locale. */
    private function collectKeys($products): void
    {
        foreach (config('shop.locales') as $locale) {
            $keys = [];
            foreach ($products as $p) {
                foreach (array_keys($this->tableSpecs((string) $p->getTranslation('description', $locale, false))) as $k) {
                    $keys[$k] = ($keys[$k] ?? 0) + 1;
                }
            }
            $keys = array_keys(array_filter($keys, fn ($n) => $n >= 2));
            usort($keys, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a)); // longest first
            $this->keys[$locale] = $keys;
        }
    }

    /** @return array<string,string> rows of the first spec table in the HTML */
    private function tableSpecs(string $html): array
    {
        $out = [];
        if (! preg_match('#<table\b.*?</table>#is', $html, $table)) {
            return $out;
        }
        preg_match_all('#<tr[^>]*>(.*?)</tr>#is', $table[0], $rows);
        foreach ($rows[1] as $row) {
            preg_match_all('#<t[dh][^>]*>(.*?)</t[dh]>#is', $row, $cells);
            if (count($cells[1]) >= 2) {
                $k = $this->text($cells[1][0]);
                if ($k !== '') {
                    $out[$k] = $this->text($cells[1][1]);
                }
            }
        }

        return $out;
    }

    /**
     * Spec list of a short description that is nothing but specs (table rows or "Key value" lines).
     *
     * @return array<string,string>|null
     */
    private function specList(string $html, string $locale): ?array
    {
        if (trim(strip_tags($html)) === '') {
            return null;
        }
        if ($table = $this->tableSpecs($html)) {
            $rest = trim(strip_tags(preg_replace('#<table\b.*?</table>#is', '', $html)));

            return count($table) >= 4 && $rest === '' ? $table : null;
        }

        $lines = array_values(array_filter(array_map(fn ($l) => $this->text($l),
            preg_split('#<br\s*/?>|</p>|</li>|\n#i', $html)), fn ($l) => $l !== ''));
        $specs = [];
        foreach ($lines as $line) {
            foreach ($this->keys[$locale] ?? [] as $key) {
                if (mb_stripos($line, $key) === 0) {
                    $specs[$key] = trim(ltrim(mb_substr($line, mb_strlen($key)), ': '));
                    continue 2;
                }
            }
        }

        // Only when the whole short description is the spec list.
        return count($specs) >= 4 && count($specs) >= 0.8 * count($lines) ? $specs : null;
    }

    /** How well a spec list agrees with the product's name and brand tag (higher is better). */
    private function score(Product $p, array $specs): int
    {
        $name = mb_strtolower((string) $p->getTranslation('name', 'ro'));
        $get = function (array $needles) use ($specs) {
            foreach ($specs as $k => $v) {
                foreach ($needles as $n) {
                    if (mb_stripos($k, $n) !== false) {
                        return mb_strtolower($v);
                    }
                }
            }

            return null;
        };
        $score = 0;

        if (preg_match('/(\d+(?:[.,]\d+)?)\s*kw/u', $name, $m) && ($power = $get(['Puterea', 'Putere', 'мощность']))
            && preg_match('/(\d+(?:[.,]\d+)?)/', $power, $pm)) {
            $score += (float) str_replace(',', '.', $m[1]) === (float) str_replace(',', '.', $pm[1]) ? 1 : -1;
        }
        $brand = $p->attributeValues->first(fn ($v) => SeoContent::isBrandAttribute($v->attribute?->slug));
        if ($brand && ($maker = $get(['Producător', 'Производитель']))) {
            $score += str_contains($maker, mb_strtolower((string) $brand->getTranslation('value', 'ro'))) ? 1 : -1;
        }
        if (($type = $get(['Tip centrală', 'Тип котла'])) !== null) {
            $condensingName = str_contains($name, 'condens');
            $condensingSpec = str_contains($type, 'condens') || str_contains($type, 'конденс');
            if ($condensingName || $condensingSpec) {
                $score += $condensingName === $condensingSpec ? 1 : -1;
            }
        }

        return $score;
    }

    /**
     * The "Tip cazan" tag must agree with the product's own spec table ("Tip centrală: Tradițional gaze"
     * vs "În condensare"); e.g. Beretta City 24 was tagged condensing.
     */
    private function fixBoilerType(Product $p): ?string
    {
        $tag = $p->attributeValues->first(fn ($v) => $v->attribute?->slug === 'tip_cazan');
        $type = mb_strtolower((string) ($this->tableSpecs((string) $p->getTranslation('description', 'ro', false))['Tip centrală'] ?? ''));
        if (! $tag || $type === '') {
            return null;
        }
        $specCondensing = str_contains($type, 'condens');
        if (! $specCondensing && ! str_contains($type, 'tradi') && ! str_contains($type, 'clasic')) {
            return null;
        }
        if (str_contains(mb_strtolower((string) $tag->getTranslation('value', 'ro')), 'condens') === $specCondensing) {
            return null;
        }
        $want = $tag->attribute->values()->get()->first(fn ($v) => str_contains(mb_strtolower((string) $v->getTranslation('value', 'ro')), 'condens') === $specCondensing);
        if (! $want) {
            return null;
        }
        if (! $this->option('dry-run')) {
            $p->attributeValues()->detach($tag->id);
            $p->attributeValues()->syncWithoutDetaching([$want->id]);
        }

        return 'boiler type '.$tag->getTranslation('value', 'ro').' → '.$want->getTranslation('value', 'ro');
    }

    private function replaceTable(string $html, array $specs): string
    {
        $rows = collect($specs)->map(fn ($v, $k) => '<tr><td>'.e($k).'</td><td>'.e($v).'</td></tr>')->implode('');

        return preg_replace('#<table\b.*?</table>#is', '<table><tbody>'.$rows.'</tbody></table>', $html, 1);
    }

    private function fixTypos(string $html): string
    {
        return strtr($html, self::TYPOS);
    }

    private function text(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5)));
    }
}
