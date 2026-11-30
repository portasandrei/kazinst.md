<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Writes SEO titles and meta descriptions (RO + RU) for products, categories and pages, aimed at
 * local searches ("... Chișinău", "... Moldova"). Like simplex.md, every title names the product
 * with its key specs and every description mentions price, delivery across Moldova and service.
 *
 * Hand-written values are never replaced: only empty fields, or fields this command wrote before
 * (tracked in the seo_generated column), are filled.
 *
 *   php artisan kazinst:seo            # fill empty / previously generated fields
 *   php artisan kazinst:seo --dry-run  # show samples, change nothing
 */
class GenerateSeo extends Command
{
    protected $signature = 'kazinst:seo {--dry-run : Print samples without saving}';

    protected $description = 'Generate local SEO titles and meta descriptions for products, categories and pages';

    private const TITLE_MAX = 65;

    private const DESC_MAX = 158;

    /** Attribute slugs whose value is worth putting in the title, in order of importance. */
    private const SPEC_ATTRIBUTES = ['putere_termica_kw', 'volum_litri', 'putere_termica_btu', 'sprafata_incalzire', 'suprafata_racire'];

    private array $samples = [];

    public function handle(): int
    {
        $locale = app()->getLocale();
        $counts = ['products' => 0, 'categories' => 0, 'pages' => 0];

        Product::with(['attributeValues.attribute', 'primaryCategory', 'categories'])->chunkById(200, function ($products) use (&$counts) {
            foreach ($products as $product) {
                $counts['products'] += $this->apply($product, fn (string $l) => $this->forProduct($product, $l));
            }
        });
        foreach (Category::all() as $category) {
            $counts['categories'] += $this->apply($category, fn (string $l) => $this->forCategory($category, $l));
        }
        foreach (Page::all() as $page) {
            $counts['pages'] += $this->apply($page, fn (string $l) => $this->forPage($page, $l));
        }

        foreach (array_slice($this->samples, 0, 12) as [$type, $locale, $title, $desc]) {
            $this->line("<comment>{$type} {$locale}</comment> {$title}\n    {$desc}");
        }
        $this->info(($this->option('dry-run') ? 'Would update' : 'Updated')." {$counts['products']} products, {$counts['categories']} categories, {$counts['pages']} pages.");
        if (! $this->option('dry-run')) {
            Cache::forget('category-tree');
            Cache::forget('sitemap.xml');
        }

        app()->setLocale($locale);

        return self::SUCCESS;
    }

    /**
     * Fills seo_title / seo_description per locale when empty or previously generated.
     *
     * @param  callable(string): ?array{0: string, 1: string}  $make
     */
    private function apply($model, callable $make): int
    {
        $generated = (array) ($model->seo_generated ?? []);
        $changed = false;
        foreach (config('shop.locales') as $locale) {
            app()->setLocale($locale); // prices and labels in this language
            $pair = $make($locale);
            if (! $pair) {
                continue;
            }
            [$title, $desc] = $pair;
            foreach (['seo_title' => $title, 'seo_description' => $desc] as $field => $value) {
                $current = trim((string) $model->getTranslation($field, $locale, false));
                $mine = ($generated[$field][$locale] ?? null) === md5($current);
                if ($current !== '' && ! $mine) {
                    continue; // written by a person: keep it
                }
                if ($current !== $value) {
                    $model->setTranslation($field, $locale, $value);
                    $changed = true;
                }
                $generated[$field][$locale] = md5($value);
            }
            if (count($this->samples) < 12 && random_int(1, 40) === 1) {
                $this->samples[] = [class_basename($model), $locale, $title, $desc];
            }
        }
        if ($changed && ! $this->option('dry-run')) {
            $model->seo_generated = $generated;
            $model->saveQuietly();
        }

        return (int) $changed;
    }

    /* ------------------------------------------------------------------ products */

    private function forProduct(Product $p, string $locale): ?array
    {
        $name = $this->clean((string) $p->getTranslation('name', $locale));
        if ($name === '') {
            return null;
        }
        $spec = $this->keySpec($p, $name, $locale);
        $price = (float) $p->price > 0 ? format_price($p->price) : null;
        $category = $p->primaryCategory ?? $p->categories->first();
        $catName = $category ? $this->clean((string) $category->getTranslation('name', $locale)) : null;

        $title = $locale === 'ru'
            ? $this->fit([$name.($spec ? ', '.$spec : '').' купить в Кишинёве', $name.($spec ? ', '.$spec : '').' — цена в Молдове', $name.' — Kazinst'])
            : $this->fit([$name.($spec ? ', '.$spec : '').' — preț în Chișinău', $name.($spec ? ', '.$spec : '').' — preț Moldova', $name.' — Kazinst']);

        $priceText = $locale === 'ru'
            ? ($price ? "Цена {$price}." : 'Цена по запросу.')
            : ($price ? "Preț {$price}." : 'Preț la cerere.');
        $service = $this->needsInstallation($catName ?? '')
            ? ($locale === 'ru' ? 'Монтаж и запуск.' : 'Montaj și punere în funcțiune.')
            : ($locale === 'ru' ? 'Консультация специалиста.' : 'Consultanță de specialitate.');
        $desc = $locale === 'ru'
            ? "{$name} — Kazinst, Кишинёв. {$priceText} {$service} Доставка по Молдове, гарантия."
            : "{$name} — Kazinst, Chișinău. {$priceText} {$service} Livrare în toată Moldova, garanție.";

        return [$title, $this->limit($desc, self::DESC_MAX)];
    }

    /** Most telling spec (power, volume, area) not already in the name, e.g. "24 kW" or "80 l". */
    private function keySpec(Product $p, string $name, string $locale): ?string
    {
        foreach (self::SPEC_ATTRIBUTES as $slug) {
            $value = $p->attributeValues->first(fn ($v) => $v->attribute?->slug === $slug);
            if (! $value) {
                continue;
            }
            $text = trim((string) $value->getTranslation('value', $locale));
            $number = preg_replace('/[^\d.,]/', '', $text);
            if ($text === '' || ($number !== '' && Str::contains($name, $number))) {
                continue;
            }

            return match ($slug) {
                'putere_termica_kw' => is_numeric(str_replace(',', '.', $text)) ? $text.' kW' : $text,
                'volum_litri' => is_numeric($text) ? $text.($locale === 'ru' ? ' л' : ' l') : $text,
                'sprafata_incalzire', 'suprafata_racire' => is_numeric($text) ? $text.' m²' : $text,
                default => $text,
            };
        }

        return null;
    }

    private function needsInstallation(string $category): bool
    {
        return (bool) preg_match('/central|cazan|boiler|condi|pomp|radiat|arz|podea|котл|бойлер|кондиц|насос|радиат|горел|пол/iu', $category);
    }

    /* ---------------------------------------------------------------- categories */

    private function forCategory(Category $c, string $locale): ?array
    {
        $tree = Category::tree();
        $node = $tree[$c->id] ?? null;
        $count = (int) ($node?->product_count ?? 0);
        $name = $this->clean((string) $c->getTranslation('name', $locale));
        if ($name === '') {
            return null;
        }
        $parent = $c->parent_id && isset($tree[$c->parent_id]) ? $this->clean((string) $tree[$c->parent_id]->getTranslation('name', $locale)) : null;
        // "Electrice" alone says little: qualify sub-categories with their parent ("Boilere electrice").
        $full = $parent && mb_strlen($name) < 14 && ! Str::contains(mb_strtolower($name), mb_strtolower($parent))
            ? $parent.' '.mb_strtolower($name) : $name;

        $brands = $this->categoryBrands($c);
        $from = $this->priceFrom($c);

        $title = $locale === 'ru'
            ? $this->fit([$full.' в Кишинёве — цены'.($brands ? ', '.implode(', ', array_slice($brands, 0, 2)) : ''), $full.' в Кишинёве — цены', $full.' — Kazinst'])
            : $this->fit([$full.' în Chișinău — prețuri'.($brands ? ', '.implode(', ', array_slice($brands, 0, 2)) : ''), $full.' în Chișinău — prețuri', $full.' — Kazinst']);

        $brandText = $brands ? implode(', ', array_slice($brands, 0, 3)) : null;
        $desc = $locale === 'ru'
            ? trim(($count ? $count.' '.$this->ruModels($count) : 'Модели').' — '.mb_strtolower($full).($brandText ? " {$brandText}" : '').($from ? " от {$from}" : '').'. Купите в Kazinst, Кишинёв: доставка по Молдове, гарантия, монтаж.')
            : trim(($count ? "{$count} modele de " : 'Modele de ').mb_strtolower($full).($brandText ? " {$brandText}" : '').($from ? " de la {$from}" : '').'. Cumpără la Kazinst, Chișinău: livrare în Moldova, garanție, montaj.');

        return [$title, $this->limit($desc, self::DESC_MAX)];
    }

    /** @return list<string> */
    private function categoryBrands(Category $c): array
    {
        $root = $c;
        $tree = Category::tree();
        while ($root->parent_id && isset($tree[$root->parent_id])) {
            $root = $tree[$root->parent_id];
        }
        if ($root->id !== $c->id) {
            // Brands of this sub-category's own products.
            return Product::published()->inCategories($c->descendantIds())
                ->with('attributeValues.attribute')->limit(300)->get()
                ->flatMap(fn ($p) => $p->attributeValues->filter(fn ($v) => $v->attribute && ($v->attribute->slug === 'brand' || str_starts_with($v->attribute->slug, 'producator'))))
                ->map(fn ($v) => (string) $v->getTranslation('value', 'ro'))
                ->reject(fn ($b) => in_array(mb_strtolower($b), ['altele', 'other'], true))
                ->countBy()->sortDesc()->keys()->take(3)->all();
        }

        return collect(Category::menuBrands()[$c->id] ?? [])->pluck('name')
            ->reject(fn ($b) => in_array(mb_strtolower($b), ['altele', 'other'], true))->take(3)->values()->all();
    }

    private function priceFrom(Category $c): ?string
    {
        $min = Product::published()->inCategories($c->descendantIds())->where('price', '>', 0)->min('price');

        return $min ? format_price($min) : null;
    }

    /* --------------------------------------------------------------------- pages */

    private function forPage(Page $page, string $locale): ?array
    {
        $ro = [
            'acasa' => ['Centrale termice, cazane și boilere în Chișinău | Kazinst', 'Kazinst: centrale termice, cazane, boilere, radiatoare și condiționere în Chișinău, cu livrare în toată Moldova, montaj și punere în funcțiune.'],
            'contacte' => ['Contacte Kazinst — magazin încălzire în Chișinău', 'Showroom Kazinst în Chișinău, str. Lunca Bâcului 26/1. Sunați-ne pentru consultanță, comenzi și service la centrale termice și boilere.'],
            'kazinst-service' => ['Service centrale termice în Chișinău | Kazinst Service', 'Kazinst Service: punere în funcțiune, deservire tehnică și reparații de centrale termice și cazane în Chișinău și în toată Moldova.'],
            'punere-in-functiune' => ['Punerea în funcțiune a centralei termice în Chișinău', 'Punere în funcțiune (PIF) a centralei termice de către tehnicieni autorizați Kazinst în Chișinău. Garanție validă, reglaje corecte, programare rapidă.'],
            'deservire-tehnica' => ['Deservire tehnică centrale termice — Chișinău | Kazinst', 'Revizia anuală și deservirea tehnică a centralei termice în Chișinău: curățare, verificări de siguranță, reglaje. Programați un tehnician Kazinst.'],
            'reparatii' => ['Reparații centrale termice în Chișinău | Kazinst', 'Reparații de centrale termice și cazane în Chișinău cu piese originale și tehnicieni autorizați. Diagnoză rapidă, garanție pentru lucrare.'],
            'reduceri' => ['Reduceri la centrale termice și boilere — Chișinău | Kazinst', 'Oferte și reduceri la centrale termice, boilere, radiatoare și accesorii în Chișinău. Prețuri reduse, livrare în toată Moldova.'],
            'parteneri' => ['Parteneri și mărci distribuite | Kazinst Moldova', 'Mărcile și partenerii Kazinst: Beretta, Viessmann, Bosch, Eldom, Tesy, Wilo și alții. Distribuitor de echipamente termice în Moldova.'],
            'privacy-policy' => ['Politica de confidențialitate | Kazinst', 'Cum prelucrează Kazinst datele personale: comenzi, cereri de apel, formular de contact, chat și cookie-uri. Drepturile dvs. conform Legii nr. 195/2024.'],
            'about-factory' => ['Despre Kazinst — echipamente termice în Moldova', 'Kazinst: magazin și service de echipamente termice în Chișinău. Centrale, cazane, boilere și radiatoare cu montaj și garanție în toată Moldova.'],
            'centrale' => ['Centrale termice în Chișinău — prețuri și montaj | Kazinst', 'Centrale termice pe gaz, electrice și cazane pe combustibil solid în Chișinău. Beretta, Viessmann, Bosch, cu montaj și punere în funcțiune.'],
            'cazane-pe-gaz' => ['Cazane pe gaz în Chișinău — prețuri | Kazinst', 'Cazane și centrale pe gaz în Chișinău: modele în condensare și clasice, cu montaj, punere în funcțiune și garanție oficială. Livrare în Moldova.'],
        ];
        $ru = [
            'acasa' => ['Газовые котлы, бойлеры и радиаторы в Кишинёве | Kazinst', 'Kazinst: газовые котлы, бойлеры, радиаторы и кондиционеры в Кишинёве. Доставка по всей Молдове, монтаж и ввод в эксплуатацию.'],
            'contacte' => ['Контакты Kazinst — магазин отопления в Кишинёве', 'Шоурум Kazinst в Кишинёве, ул. Лунка Бычулуй 26/1. Звоните за консультацией, заказом и сервисом котлов и бойлеров.'],
            'kazinst-service' => ['Сервис газовых котлов в Кишинёве | Kazinst Service', 'Kazinst Service: ввод в эксплуатацию, техническое обслуживание и ремонт газовых котлов в Кишинёве и по всей Молдове.'],
            'punere-in-functiune' => ['Ввод в эксплуатацию газового котла в Кишинёве', 'Ввод в эксплуатацию котла авторизованными мастерами Kazinst в Кишинёве. Сохранение гарантии, правильная настройка, быстрая запись.'],
            'deservire-tehnica' => ['Техобслуживание газовых котлов в Кишинёве | Kazinst', 'Ежегодное техническое обслуживание котла в Кишинёве: чистка, проверка безопасности, настройка. Вызовите мастера Kazinst.'],
            'reparatii' => ['Ремонт газовых котлов в Кишинёве | Kazinst', 'Ремонт газовых котлов в Кишинёве с оригинальными запчастями и авторизованными мастерами. Быстрая диагностика, гарантия на работу.'],
            'reduceri' => ['Скидки на котлы и бойлеры в Кишинёве | Kazinst', 'Акции и скидки на газовые котлы, бойлеры, радиаторы и комплектующие в Кишинёве. Доставка по всей Молдове.'],
            'parteneri' => ['Партнёры и бренды | Kazinst Молдова', 'Бренды и партнёры Kazinst: Beretta, Viessmann, Bosch, Eldom, Tesy, Wilo и другие. Дистрибьютор отопительного оборудования в Молдове.'],
            'privacy-policy' => ['Политика конфиденциальности | Kazinst', 'Как Kazinst обрабатывает персональные данные: заказы, заявки на звонок, форма связи, чат и cookie. Ваши права по Закону № 195/2024.'],
            'about-factory' => ['О компании Kazinst — отопление в Молдове', 'Kazinst: магазин и сервис отопительного оборудования в Кишинёве. Котлы, бойлеры и радиаторы с монтажом и гарантией по всей Молдове.'],
            'centrale' => ['Котлы отопления в Кишинёве — цены и монтаж | Kazinst', 'Газовые, электрические и твердотопливные котлы в Кишинёве: Beretta, Viessmann, Bosch, с монтажом и вводом в эксплуатацию.'],
            'cazane-pe-gaz' => ['Газовые котлы в Кишинёве — цены | Kazinst', 'Газовые котлы в Кишинёве: конденсационные и классические модели с монтажом, вводом в эксплуатацию и официальной гарантией.'],
        ];
        $set = $locale === 'ru' ? $ru : $ro;
        if (isset($set[$page->slug])) {
            return $set[$page->slug];
        }

        // Blog articles and new pages: title + local suffix, description from the text.
        $title = $this->clean((string) $page->getTranslation('title', $locale, false));
        if ($title === '') {
            return null;
        }
        $text = str(strip_tags(str_replace('<', ' <', (string) $page->getTranslation('content', $locale, false))))->squish()->toString();

        return [
            $this->fit([$title.($locale === 'ru' ? ' — Кишинёв | Kazinst' : ' — Chișinău | Kazinst'), $title.' | Kazinst', $title]),
            $this->limit($text !== '' ? $text : $title, self::DESC_MAX),
        ];
    }

    /* ------------------------------------------------------------------- helpers */

    /** Russian plural: 1 модель, 2 модели, 5 моделей. */
    private function ruModels(int $n): string
    {
        $m10 = $n % 10;
        $m100 = $n % 100;

        return match (true) {
            $m10 === 1 && $m100 !== 11 => 'модель',
            $m10 >= 2 && $m10 <= 4 && ($m100 < 12 || $m100 > 14) => 'модели',
            default => 'моделей',
        };
    }

    /** First candidate that fits the title length, else the last one shortened. */
    private function fit(array $candidates): string
    {
        foreach ($candidates as $c) {
            if (mb_strlen($c) <= self::TITLE_MAX) {
                return $c;
            }
        }

        return $this->limit(end($candidates), self::TITLE_MAX);
    }

    private function limit(string $text, int $max): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max - 1);

        return rtrim(mb_substr($cut, 0, (int) (mb_strrpos($cut, ' ') ?: $max - 1)), ' ,.;:—-').'…';
    }

    /** Product names imported in CAPITALS read better in title case ("CENTRALA BERETTA" → "Centrala Beretta"). */
    private function clean(string $text): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)));
        if ($text !== '' && mb_strtoupper($text) === $text && preg_match('/\p{L}{4}/u', $text)) {
            $text = preg_replace_callback('/\p{L}+/u', fn ($m) => mb_strlen($m[0]) <= 3 && ! preg_match('/[aeiouăîâ]/iu', $m[0]) ? $m[0] : mb_convert_case($m[0], MB_CASE_TITLE), $text);
        }

        return $text;
    }
}
