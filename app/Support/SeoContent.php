<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;

/**
 * Search-oriented text built from the shop's own data: category search phrases, category stats,
 * a short category intro and FAQs for categories and products (shown on the page and as FAQPage JSON-LD).
 * Everything is derived from live data (counts, prices, brands, stock), so it never goes stale.
 */
class SeoContent
{
    /** Search phrase for a category ("Centrale termice pe gaz"), or its own name. */
    public static function categoryPhrase(Category $c, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return config("seo.categories.{$c->slug}.{$locale}") ?: trim((string) $c->getTranslation('name', $locale));
    }

    public static function rootSlug(Category $c): string
    {
        $tree = Category::tree();
        $root = $tree[$c->id] ?? $c;
        while ($root->parent_id && isset($tree[$root->parent_id])) {
            $root = $tree[$root->parent_id];
        }

        return (string) $root->slug;
    }

    public static function isInstalled(?Category $c): bool
    {
        return $c && in_array(self::rootSlug($c), config('seo.installed', []), true);
    }

    /** @return array{count:int, min:?float, max:?float, brands:list<string>, unpriced:bool} */
    public static function categoryStats(Category $c): array
    {
        return Cache::remember("seo-stats:{$c->id}", now()->addHours(6), function () use ($c) {
            $ids = $c->descendantIds();
            $priced = Product::published()->inCategories($ids)->where('price', '>', 0);
            $brands = Product::published()->inCategories($ids)
                ->with('attributeValues.attribute')->limit(400)->get()
                ->flatMap(fn ($p) => $p->attributeValues->filter(fn ($v) => self::isBrandAttribute($v->attribute?->slug)))
                ->map(fn ($v) => trim((string) $v->getTranslation('value', 'ro')))
                ->reject(fn ($b) => $b === '' || in_array(mb_strtolower($b), ['altele', 'other', 'другие'], true))
                ->countBy()->sortDesc()->keys()->take(5)->values()->all();

            return [
                'count' => (int) (Category::tree()[$c->id]->product_count ?? 0),
                'min' => ($v = (clone $priced)->min('price')) ? (float) $v : null,
                'max' => ($v = (clone $priced)->max('price')) ? (float) $v : null,
                'brands' => $brands,
                'unpriced' => Product::published()->inCategories($ids)->where(fn ($q) => $q->whereNull('price')->orWhere('price', '<=', 0))->exists(),
            ];
        });
    }

    /** Drop cached category stats (after imports, brand fixes or SEO regeneration). */
    public static function flush(): void
    {
        foreach (Category::pluck('id') as $id) {
            Cache::forget("seo-stats:{$id}");
        }
    }

    public static function isBrandAttribute(?string $slug): bool
    {
        return $slug === 'brand' || str_starts_with((string) $slug, 'producator');
    }

    /* ---------------------------------------------------------------- categories */

    /** Short intro paragraph for categories without a written description. */
    public static function categoryIntro(Category $c): ?string
    {
        $s = self::categoryStats($c);
        if ($s['count'] === 0) {
            return null;
        }
        $ru = app()->getLocale() === 'ru';
        $phrase = self::categoryPhrase($c);
        $brands = $s['brands'] ? implode(', ', array_slice($s['brands'], 0, 4)) : null;
        $price = $s['min'] ? ($s['max'] && $s['max'] > $s['min']
            ? ($ru ? 'от '.format_price($s['min']).' до '.format_price($s['max']) : 'de la '.format_price($s['min']).' până la '.format_price($s['max']))
            : ($ru ? 'от '.format_price($s['min']) : 'de la '.format_price($s['min']))) : null;
        $installed = self::isInstalled($c);

        if ($ru) {
            return trim("{$phrase} в Кишинёве: в каталоге Kazinst {$s['count']} ".self::ruModels($s['count'])
                .($brands ? (count($s['brands']) === 1 ? ' от производителя ' : ' от производителей ').$brands : '').($price ? ", цены {$price}" : '').'. '
                .'Доставляем по Кишинёву и по всей Молдове'.($installed ? ', выполняем монтаж, ввод в эксплуатацию и сервисное обслуживание' : '').'. '
                .'Консультанты Kazinst помогут подобрать модель под ваш дом или объект — позвоните '.setting('phone_main').' или напишите в чат.');
        }

        return trim("{$phrase} în Chișinău: în catalogul Kazinst găsiți {$s['count']} ".($s['count'] === 1 ? 'model' : 'modele')
            .($brands ? (count($s['brands']) === 1 ? ' de la producătorul ' : ' de la producătorii ').$brands : '').($price ? ", cu prețuri {$price}" : '').'. '
            .'Livrăm în Chișinău și în toată Moldova'.($installed ? ', iar echipa Kazinst Service face montajul, punerea în funcțiune și deservirea tehnică' : '').'. '
            ."Consultanții Kazinst vă ajută să alegeți modelul potrivit pentru casa sau afacerea dvs. — sunați la ".setting('phone_main').' sau scrieți-ne în chat.');
    }

    /** @return list<array{0:string,1:string}> question => answer pairs */
    public static function categoryFaq(Category $c): array
    {
        $s = self::categoryStats($c);
        if ($s['count'] === 0) {
            return [];
        }
        $ru = app()->getLocale() === 'ru';
        $phrase = self::categoryPhrase($c);
        $root = self::rootSlug($c);
        $faq = [];

        if ($s['min']) {
            $range = $s['max'] && $s['max'] > $s['min'] ? format_price($s['min']).' – '.format_price($s['max']) : format_price($s['min']);
            $faq[] = $ru
                ? ["{$phrase} в Кишинёве: какие цены?", "В Kazinst {$s['count']} ".self::ruModels($s['count'])." — цены {$range}.".($s['unpriced'] ? ' Цену некоторых моделей уточняем по запросу.' : '').' Цены на сайте актуальные, со скидками там, где они действуют.']
                : ["{$phrase} în Chișinău: ce prețuri aveți?", "La Kazinst sunt {$s['count']} ".($s['count'] === 1 ? 'model' : 'modele')." — prețuri {$range}.".($s['unpriced'] ? ' Pentru unele modele prețul se confirmă la cerere.' : '').' Prețurile de pe site sunt actuale, cu reducerile în vigoare.'];
        }
        if ($s['brands']) {
            $list = implode(', ', $s['brands']);
            $faq[] = $ru
                ? ['Какие бренды есть в наличии?', "{$list}. Поможем сравнить модели и выбрать подходящую по мощности, размеру и бюджету."]
                : ['Ce branduri aveți?', "{$list}. Vă ajutăm să comparați modelele și să alegeți după putere, dimensiuni și buget."];
        }
        if ($sizing = self::sizingAnswer($root, $ru)) {
            $faq[] = $sizing;
        }
        $faq[] = self::deliveryFaq($ru);
        if (self::isInstalled($c)) {
            $faq[] = self::installFaq($ru);
        }

        return $faq;
    }

    /** Rule-of-thumb sizing question for heating and cooling categories. */
    private static function sizingAnswer(string $root, bool $ru): ?array
    {
        return match ($root) {
            'centrale' => $ru
                ? ['Какой мощности нужен котёл?', 'Ориентировочно 1 кВт на 10 м² для утеплённого дома с потолками 2,5–2,7 м; для слабо утеплённого дома — больше. Точную мощность рассчитают наши специалисты по площади, утеплению и потребности в горячей воде.']
                : ['Ce putere trebuie să aibă centrala?', 'Orientativ, 1 kW la 10 m² pentru o casă bine izolată, cu tavan de 2,5–2,7 m; pentru o casă slab izolată — mai mult. Puterea exactă o calculează specialiștii noștri după suprafață, izolație și necesarul de apă caldă.'],
            'conditionere' => $ru
                ? ['Какой мощности нужен кондиционер?', 'Ориентировочно: 9000 BTU — до 25 м², 12000 BTU — до 35 м², 18000 BTU — до 50 м², 24000 BTU — до 70 м². На выбор также влияют солнечная сторона, этаж и количество людей.']
                : ['Ce putere de aer condiționat îmi trebuie?', 'Orientativ: 9000 BTU — până la 25 m², 12000 BTU — până la 35 m², 18000 BTU — până la 50 m², 24000 BTU — până la 70 m². Contează și orientarea spre soare, etajul și numărul de persoane.'],
            'boilere' => $ru
                ? ['Какой объём бойлера выбрать?', 'Ориентировочно 30–50 л на одного человека в день: для 2 человек — 50–80 л, для семьи из 3–4 человек — 80–120 л. Если есть ванна, берите объём больше.']
                : ['Ce volum de boiler să aleg?', 'Orientativ 30–50 l de persoană pe zi: pentru 2 persoane — 50–80 l, pentru o familie de 3–4 persoane — 80–120 l. Dacă aveți cadă, alegeți un volum mai mare.'],
            default => null,
        };
    }

    private static function deliveryFaq(bool $ru): array
    {
        $free = setting('free_delivery_from');

        return $ru
            ? ['Доставляете по Молдове?', 'Да. Доставляем по Кишинёву и по всей Молдове'.($free ? ', по Кишинёву — бесплатно при заказе от '.format_price($free) : '').'. Можно также забрать заказ в магазине: '.setting_localized('address').', '.setting_localized('working_hours').'.']
            : ['Livrați în toată Moldova?', 'Da. Livrăm în Chișinău și în toată Moldova'.($free ? ', în Chișinău — gratuit pentru comenzi de la '.format_price($free) : '').'. Puteți ridica comanda și din magazin: '.setting_localized('address').', '.setting_localized('working_hours').'.'];
    }

    private static function installFaq(bool $ru): array
    {
        return $ru
            ? ['Делаете монтаж и ввод в эксплуатацию?', 'Да. Kazinst Service выполняет монтаж, ввод в эксплуатацию, техническое обслуживание и ремонт. Запись по телефону '.setting('phone_service', setting('phone_main')).'.']
            : ['Faceți montajul și punerea în funcțiune?', 'Da. Kazinst Service face montajul, punerea în funcțiune, deservirea tehnică și reparațiile. Programare la telefon '.setting('phone_service', setting('phone_main')).'.'];
    }

    /* ------------------------------------------------------------------ products */

    /** @return list<array{0:string,1:string}> */
    public static function productFaq(Product $p): array
    {
        $ru = app()->getLocale() === 'ru';
        $name = trim(preg_replace('/\s+/u', ' ', (string) $p->name));
        $category = $p->canonicalCategory();
        $faq = [];

        if ((float) $p->price > 0) {
            $price = format_price($p->price);
            $sale = $p->isOnSale() && $p->regular_price ? format_price($p->regular_price) : null;
            $faq[] = $ru
                ? ["Сколько стоит {$name}?", "Цена в Kazinst — {$price}".($sale ? " (вместо {$sale})" : '').'. Оформите заказ на сайте или позвоните '.setting('phone_main').'.']
                : ["Cât costă {$name}?", "Prețul la Kazinst este {$price}".($sale ? " (în loc de {$sale})" : '').'. Comandați pe site sau sunați la '.setting('phone_main').'.'];
        } else {
            $faq[] = $ru
                ? ["Сколько стоит {$name}?", 'Цену уточняем по запросу: позвоните '.setting('phone_main').' или оставьте заявку на сайте — ответим в рабочее время.']
                : ["Cât costă {$name}?", 'Prețul se confirmă la cerere: sunați la '.setting('phone_main').' sau lăsați o cerere pe site — răspundem în orele de lucru.'];
        }

        $faq[] = match ($p->stock_status) {
            'outofstock' => $ru ? ['Есть в наличии?', 'Сейчас нет в наличии. Позвоните нам — сообщим срок поставки или предложим аналог.'] : ['Este în stoc?', 'Momentan nu este în stoc. Sunați-ne — vă spunem termenul de livrare sau vă propunem o alternativă.'],
            'onbackorder' => $ru ? ['Есть в наличии?', 'Доступно под заказ. Срок поставки сообщим при оформлении.'] : ['Este în stoc?', 'Disponibil la comandă. Termenul de livrare îl confirmăm la plasarea comenzii.'],
            default => $ru ? ['Есть в наличии?', 'Да, есть в наличии в Кишинёве.'] : ['Este în stoc?', 'Da, este în stoc în Chișinău.'],
        };

        if ($specs = self::productSpecsAnswer($p, $ru)) {
            $faq[] = $specs;
        }
        $faq[] = self::deliveryFaq($ru);
        if (self::isInstalled($category)) {
            $faq[] = self::installFaq($ru);
        }

        return $faq;
    }

    /** "What power / area / volume?" from the product's own attributes, if it has any. */
    private static function productSpecsAnswer(Product $p, bool $ru): ?array
    {
        $get = fn (string $slug) => trim((string) $p->attributeValues->first(fn ($v) => $v->attribute?->slug === $slug)?->value);
        $parts = [];
        if (($kw = $get('putere_termica_kw')) !== '') {
            $parts[] = ($ru ? 'тепловая мощность ' : 'putere termică ').$kw.(is_numeric(str_replace(',', '.', $kw)) ? ($ru ? ' кВт' : ' kW') : '');
        }
        if (($area = $get('sprafata_incalzire')) !== '' || ($area = $get('suprafata_racire')) !== '') {
            $parts[] = ($ru ? 'площадь до ' : 'suprafață până la ').$area.(is_numeric($area) ? ' m²' : '');
        }
        if (($vol = $get('volum_litri')) !== '') {
            $parts[] = ($ru ? 'объём ' : 'volum ').$vol.(is_numeric($vol) ? ($ru ? ' л' : ' l') : '');
        }
        if (! $parts) {
            return null;
        }

        return $ru
            ? ['Какие основные характеристики?', mb_ucfirst(implode(', ', $parts)).'. Полные характеристики — в таблице выше.']
            : ['Care sunt caracteristicile principale?', mb_ucfirst(implode(', ', $parts)).'. Toate caracteristicile sunt în tabelul de mai sus.'];
    }

    /* ------------------------------------------------------------------- JSON-LD */

    /** @param list<array{0:string,1:string}> $faq */
    public static function faqJsonLd(array $faq): ?array
    {
        return $faq ? [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($qa) => [
                '@type' => 'Question',
                'name' => $qa[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
            ], $faq),
        ] : null;
    }

    public static function ruModels(int $n): string
    {
        $mod10 = $n % 10;
        $mod100 = $n % 100;

        return match (true) {
            $mod10 === 1 && $mod100 !== 11 => 'модель',
            $mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14) => 'модели',
            default => 'моделей',
        };
    }
}
