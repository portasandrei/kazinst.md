<?php

namespace App\Console\Commands;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Corrects brand tags that contradict the product name (WooCommerce data had e.g. E.C.A, Demrad and
 * Weili boilers tagged "Viessmann", Midea/Haier boilers tagged "Eldom").
 *
 * When the name contains a known brand and the product's brand tag is a different brand, the tag is
 * replaced by the brand from the name, in the same brand attribute (the value is created if missing).
 * Spelling variants that already agree with the tag ("Woody Son" = Wody Son, "Vitodens" = Viessmann)
 * are left alone.
 *
 *   php artisan kazinst:fix-brands --dry-run
 *   php artisan kazinst:fix-brands
 */
class FixBrands extends Command
{
    protected $signature = 'kazinst:fix-brands {--dry-run : List the changes without saving}';

    protected $description = 'Fix product brand tags that contradict the product name';

    /** Brands missing from the WooCommerce brand lists, recognised in product names. */
    private const EXTRA_BRANDS = ['E.C.A', 'Demrad', 'Weili', 'Midea', 'Haier', 'Kanion'];

    /** Name fragments => brand they mean (product lines and spelling variants). */
    private const ALIASES = ['vitodens' => 'Viessmann', 'vitopend' => 'Viessmann', 'woody son' => 'Wody Son', 'ever ' => 'Everpower'];

    public function handle(): int
    {
        $attributes = Attribute::where('slug', 'brand')->orWhere('slug', 'like', 'producator%')->pluck('id');
        $known = AttributeValue::whereIn('attribute_id', $attributes)->get()
            ->map(fn ($v) => (string) $v->getTranslation('value', 'ro'))
            ->concat(self::EXTRA_BRANDS)
            ->reject(fn ($b) => in_array(mb_strtolower($b), ['altele', 'other'], true))
            ->unique(fn ($b) => $this->key($b))->values();

        $changes = [];
        foreach (Product::with('attributeValues')->get() as $product) {
            $tags = $product->attributeValues->whereIn('attribute_id', $attributes);
            if ($tags->isEmpty()) {
                continue;
            }
            $name = ' '.$this->key((string) $product->getTranslation('name', 'ro')).' ';
            $tagged = $tags->map(fn ($v) => $this->key((string) $v->getTranslation('value', 'ro')))->all();

            // The name already agrees with a tag (directly or through an alias): nothing to do.
            if (collect($tagged)->contains(fn ($t) => str_contains($name, ' '.$t.' ') || $this->aliasFor($name) === $t)) {
                continue;
            }
            $brand = $known->first(fn ($b) => str_contains($name, ' '.$this->key($b).' '));
            if (! $brand) {
                continue; // name names no brand: keep the tag
            }
            $changes[] = [$product, $tags->first(), $brand];
        }

        foreach ($changes as [$product, $old, $brand]) {
            $this->line("#{$product->id} {$product->getTranslation('name', 'ro')}: <comment>{$old->getTranslation('value', 'ro')}</comment> → <info>{$brand}</info>");
        }

        if (! $this->option('dry-run') && $changes) {
            DB::transaction(function () use ($changes) {
                foreach ($changes as [$product, $old, $brand]) {
                    $value = AttributeValue::where('attribute_id', $old->attribute_id)->get()
                        ->first(fn ($v) => $this->key((string) $v->getTranslation('value', 'ro')) === $this->key($brand))
                        ?? AttributeValue::create(['attribute_id' => $old->attribute_id, 'slug' => Str::slug($brand), 'value' => ['ro' => $brand, 'ru' => $brand]]);
                    $product->attributeValues()->detach($old->id);
                    $product->attributeValues()->syncWithoutDetaching([$value->id]);
                }
            });
            Category::flushTree();
            Cache::forget('menu-brands');
            Cache::forget('sitemap.xml');
            \App\Support\SeoContent::flush();
        }
        $this->info(($this->option('dry-run') ? 'Would fix ' : 'Fixed ').count($changes).' products.');

        return self::SUCCESS;
    }

    private function aliasFor(string $name): ?string
    {
        foreach (self::ALIASES as $fragment => $brand) {
            if (str_contains($name, ' '.$fragment)) {
                return $this->key($brand);
            }
        }

        return null;
    }

    /** Comparable form: lower case, no dots, single spaces ("E.C.A." → "eca"). */
    private function key(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', preg_replace('/[^\p{L}\p{N}\s]/u', ' ', str_replace('.', '', mb_strtolower($text)))));
    }
}
