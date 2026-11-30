<?php

namespace Tests\Feature;

class ProductSlugRedirectTest extends ShopTestCase
{
    public function test_renaming_a_product_slug_redirects_the_old_urls(): void
    {
        $cat = $this->category('cazane-pe-gaz', $this->category('centrale'));
        $p = $this->product(['slug' => 'centrala-in-condensare-beretta-ciao-25c-2'], $cat);
        $oldRo = $p->url();
        $oldRu = $p->url('ru');

        $p->update(['slug' => 'centrala-termica-beretta-city-24-kw']);

        $this->get($oldRo)->assertRedirect($p->url())->assertStatus(301);
        $this->get($oldRu)->assertRedirect($p->url('ru'))->assertStatus(301);
        $this->get($p->url())->assertOk();
    }
}
