<?php

namespace Tests\Feature;

use App\Models\Attribute;
use App\Models\AttributeValue;

class SeoContentTest extends ShopTestCase
{
    public function test_category_page_uses_the_search_phrase_and_shows_intro_and_faq(): void
    {
        $root = $this->category('centrale');
        $gas = $this->category('cazane-pe-gaz', $root);
        $this->product(['regular_price' => 12000], $gas);
        $this->product(['regular_price' => 30000], $gas);

        $html = $this->get($gas->url())->assertOk()->getContent();

        $this->assertStringContainsString('<h1', $html);
        $this->assertMatchesRegularExpression('#<h1[^>]*>\s*Centrale termice pe gaz\s*</h1>#u', $html);
        $this->assertStringContainsString('în catalogul Kazinst găsiți 2 modele', $html);
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        $this->assertStringContainsString('Ce putere trebuie să aibă centrala?', $html);
        $this->assertStringContainsString('Faceți montajul și punerea în funcțiune?', $html);
    }

    public function test_filtered_category_listing_has_no_seo_text(): void
    {
        $gas = $this->category('cazane-pe-gaz', $this->category('centrale'));
        $this->product([], $gas);

        $this->get($gas->url().'?sort=price')->assertOk()->assertDontSee('FAQPage', false);
    }

    public function test_product_page_has_faq_and_product_structured_data_with_brand(): void
    {
        $gas = $this->category('cazane-pe-gaz', $this->category('centrale'));
        $p = $this->product(['name' => ['ro' => 'Centrala Beretta Ciao 24', 'ru' => 'Котёл Beretta Ciao 24'], 'regular_price' => 15000], $gas);
        $brand = Attribute::create(['slug' => 'brand', 'name' => ['ro' => 'Brand']]);
        $p->attributeValues()->attach(AttributeValue::create(['attribute_id' => $brand->id, 'slug' => 'beretta', 'value' => ['ro' => 'Beretta']])->id);

        $html = $this->get($p->url())->assertOk()->getContent();

        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        $this->assertStringContainsString('Cât costă Centrala Beretta Ciao 24?', $html);
        $this->assertStringContainsString('"brand":{"@type":"Brand","name":"Beretta"}', $html);

        $this->get($p->url('ru'))->assertOk()->assertSee('Сколько стоит Котёл Beretta Ciao 24?');
    }

    public function test_seo_command_titles_categories_with_the_search_phrase(): void
    {
        $gas = $this->category('cazane-pe-gaz', $this->category('centrale'));
        $this->product(['regular_price' => 9000], $gas);

        $this->artisan('kazinst:seo')->assertSuccessful();

        $gas->refresh();
        $this->assertStringStartsWith('Centrale termice pe gaz în Chișinău', $gas->getTranslation('seo_title', 'ro'));
        $this->assertStringStartsWith('Газовые котлы в Кишинёве', $gas->getTranslation('seo_title', 'ru'));
    }
}
