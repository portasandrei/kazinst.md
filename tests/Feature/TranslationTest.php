<?php

namespace Tests\Feature;

use App\Contracts\ChatCompletionClient;
use App\Contracts\Translator;
use App\Services\Translation\GlossaryTranslator;
use App\Services\Translation\MemoryTranslator;
use App\Services\Translation\OpenAiTranslator;
use App\Services\Translation\TranslationService;

class TranslationTest extends ShopTestCase
{
    public function test_glossary_translates_names_with_agreement_and_keeps_codes(): void
    {
        $t = new GlossaryTranslator;

        $this->assertSame('Труба медная 18 мм', $t->translateOne('Teava cupru 18 mm'));
        $this->assertSame('Отвод медный 18', $t->translateOne('Cot cupru 18'));
        $this->assertSame('Котёл газовый Beretta Ciao 24 кВт', $t->translateOne('Centrala pe gaz Beretta Ciao 24 kW'));
        $this->assertSame('Кран с рукояткой Everline 1/2', $t->translateOne('Robinet cu maneta Everline 1/2'));
        $this->assertSame('Переходник медный 18x1/2 НР', $t->translateOne('Adaptor cupru 18x1/2 M'));
        $this->assertSame('БОЙЛЕР MIDEA KITCHEN 10 л', $t->translateOne('BOILER MIDEA KITCHEN 10 L'));
        // Units inside model codes stay untouched.
        $this->assertSame('Насос циркуляционный Grundfos Alpha2 L 25-80', $t->translateOne('Pompa de circulare Grundfos Alpha2 L 25-80'));
        $this->assertSame('Тёплые полы', $t->translateOne('Podele calde'));
        $this->assertSame('80 л', $t->translateOne('80 litri'));
        $this->assertNull($t->translateOne('Viessmann'));
        $this->assertSame([], $t->translate(['<p>Text</p>'], Translator::HTML));
    }

    public function test_service_fills_missing_ru_and_never_overwrites_human_edits(): void
    {
        $cat = $this->category('boilere');
        $copied = $this->product(['name' => ['ro' => 'Teava cupru 22 mm', 'ru' => 'Teava cupru 22 mm']]);
        $edited = $this->product(['name' => ['ro' => 'Cot cupru 22', 'ru' => 'Угол медный 22 (ручной перевод)']]);

        $service = new TranslationService([new GlossaryTranslator]);
        $report = $service->fill('ru', ['categories', 'products']);

        $this->assertSame('Бойлеры', $cat->fresh()->getTranslation('name', 'ru', false));
        $this->assertSame('Труба медная 22 мм', $copied->fresh()->getTranslation('name', 'ru', false));
        $this->assertSame('Угол медный 22 (ручной перевод)', $edited->fresh()->getTranslation('name', 'ru', false));
        $this->assertSame(1, $report['products.name']['translated']);
        $this->assertDatabaseHas('machine_translations', ['translatable_id' => $copied->id, 'field' => 'name', 'engine' => 'glossary']);

        // A second run changes nothing.
        $again = $service->fill('ru', ['products']);
        $this->assertSame(0, $again['products.name']['translated']);
    }

    public function test_openai_engine_upgrades_glossary_translations(): void
    {
        $product = $this->product(['name' => ['ro' => 'Teava cupru 22 mm'], 'description' => ['ro' => '<p>Țeavă de cupru</p>']]);
        (new TranslationService([new GlossaryTranslator]))->fill('ru', ['products']);

        $client = new class implements ChatCompletionClient
        {
            public function complete(array $messages, array $tools, array $options = []): ?array
            {
                $in = json_decode($messages[1]['content'], true);
                $out = array_map(fn ($v) => str_contains($v, '<p>') ? '<p>Медная труба</p>' : 'Труба медная 22 мм (AI)', $in);

                return ['choices' => [['message' => ['content' => json_encode($out, JSON_UNESCAPED_UNICODE)]]]];
            }
        };
        (new TranslationService([new OpenAiTranslator($client), new GlossaryTranslator]))->fill('ru', ['products']);

        $product->refresh();
        $this->assertSame('Труба медная 22 мм (AI)', $product->getTranslation('name', 'ru', false));
        $this->assertSame('<p>Медная труба</p>', $product->getTranslation('description', 'ru', false));
    }

    public function test_memory_translates_html_node_by_node_and_keeps_markup(): void
    {
        $memory = new MemoryTranslator(['ru' => ['Putere nominală' => 'Номинальная мощность', 'Tip  centrală' => 'Тип котла', '280 m2' => '280 м²']]);
        $html = "<table>\n\t\t<tr><td>Putere nominală</td><td>2 x 28 (KW)</td></tr>\n<tr><td class=\"x\">Tip centrală</td><td>280 m2</td></tr></table>";

        $this->assertSame(
            ['a' => "<table>\n<tr><td>Номинальная мощность</td><td>2 x 28 (KW)</td></tr>\n<tr><td class=\"x\">Тип котла</td><td>280 м²</td></tr></table>"],
            $memory->translate(['a' => $html], Translator::HTML),
        );
        // One unknown node keeps the whole text for the next engine; brands-only text and labels are not its job.
        $this->assertSame([], $memory->translate(['b' => '<p>Putere nominală</p><p>Garanție</p>', 'c' => '<p>BERETTA</p>'], Translator::HTML));
        $this->assertSame([], $memory->translate(['d' => 'Putere nominală'], Translator::LABEL));
    }

    public function test_engines_fall_through_and_rerun_is_a_no_op(): void
    {
        $known = $this->product(['description' => ['ro' => '<p>Țeavă de cupru</p>']]);
        $unknown = $this->product(['description' => ['ro' => '<p>Robinet</p>']]);
        $leftover = $this->product(['description' => ['ro' => '<p>Țeavă de cupru</p>', 'ru' => '<p>Teava veche din importul WordPress</p>']]);

        $calls = 0;
        $client = new class($calls) implements ChatCompletionClient
        {
            public function __construct(public int &$calls) {}

            public function complete(array $messages, array $tools, array $options = []): ?array
            {
                $this->calls++;
                $out = array_map(fn () => '<p>Кран (AI)</p>', json_decode($messages[1]['content'], true));

                return ['choices' => [['message' => ['content' => json_encode($out, JSON_UNESCAPED_UNICODE)]]]];
            }
        };
        $service = new TranslationService([new MemoryTranslator(['ru' => ['Țeavă de cupru' => 'Медная труба']]), new OpenAiTranslator($client), new GlossaryTranslator]);

        $report = $service->fill('ru', ['products']);

        $this->assertSame('<p>Медная труба</p>', $known->fresh()->getTranslation('description', 'ru', false));
        $this->assertSame('<p>Кран (AI)</p>', $unknown->fresh()->getTranslation('description', 'ru', false));
        $this->assertSame('<p>Медная труба</p>', $leftover->fresh()->getTranslation('description', 'ru', false));
        $this->assertSame(3, $report['products.description']['translated']);
        $this->assertSame(1, $calls);

        // The memory outranks OpenAI, so nothing is sent again and nothing changes.
        $again = $service->fill('ru', ['products']);
        $this->assertSame(0, $again['products.description']['translated']);
        $this->assertSame(1, $calls);
    }

    public function test_translate_command_runs_offline(): void
    {
        config(['shop.openai.key' => null]);
        $this->category('radiatoare');

        $this->artisan('kazinst:translate', ['--only' => 'categories'])->assertSuccessful();
        $this->artisan('kazinst:translate', ['--engine' => 'openai'])->assertFailed();
        $this->artisan('kazinst:translate', ['--only' => 'nope'])->assertExitCode(2);
    }
}
