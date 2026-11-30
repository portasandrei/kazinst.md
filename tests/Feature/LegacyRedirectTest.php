<?php

namespace Tests\Feature;

class LegacyRedirectTest extends ShopTestCase
{
    public function test_old_wordpress_paths_redirect_even_without_a_matching_route(): void
    {
        $this->category('centrale');

        $this->get('/kazinst-service/reparatii')->assertStatus(301)->assertRedirect('/reparatii');
        $this->get('/ru/kazinst-service/punere-in-functiune')->assertStatus(301)->assertRedirect('/ru/punere-in-functiune');
        $this->get('/centrale/cazane-pe-gaz')->assertStatus(301)->assertRedirect('/categorie/centrale/cazane-pe-gaz');
        $this->get('/portfolio/demo-page')->assertNotFound();
    }

    public function test_messenger_buttons_follow_the_settings(): void
    {
        \App\Models\Setting::updateOrCreate(['key' => 'whatsapp_phone'], ['value' => '+373 61 000 536']);
        \App\Models\Setting::updateOrCreate(['key' => 'viber_phone'], ['value' => '']);
        \App\Models\Setting::updateOrCreate(['key' => 'tiktok_url'], ['value' => 'https://www.tiktok.com/@kazinst']);
        \Illuminate\Support\Facades\Cache::flush();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('https://wa.me/37361000536', $html);
        $this->assertStringNotContainsString('viber://chat', $html);
        $this->assertStringContainsString('https://www.tiktok.com/@kazinst', $html);
    }
}
