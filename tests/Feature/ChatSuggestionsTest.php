<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Settings;
use App\Models\Setting;
use Livewire\Livewire;

class ChatSuggestionsTest extends ShopTestCase
{
    public function test_chat_shows_built_in_questions_until_edited(): void
    {
        $this->get('/')->assertSee('Cum vă putem contacta?'); // name/phone step first
        $this->withSession(['chat_intro_done' => true]);
        $this->get('/')->assertSee('Ce centrală pe gaz pentru 120 m²?');
        $this->get('/ru')->assertSee('Какой газовый котёл на 120 м²?');

        Setting::put('chat_suggestions_ro', "Cât costă montajul?\nAveți reduceri?");
        $this->get('/')->assertSee('Cât costă montajul?')->assertSee('Aveți reduceri?')->assertDontSee('Ce centrală pe gaz pentru 120 m²?');
        $this->get('/ru')->assertSee('Какой газовый котёл на 120 м²?'); // Russian list unchanged
    }

    public function test_settings_start_with_defaults_and_save_the_edited_list(): void
    {
        $admin = $this->user(Role::Admin);

        Livewire::actingAs($admin)->test(Settings::class)
            ->assertSet('values.chat_suggestions_ro', "Ce centrală pe gaz pentru 120 m²?\nAm nevoie de un tehnician\nBoiler 80 litri")
            ->set('values.site_name', 'Kazinst')->set('values.phone_main', '+373 22 866 877')
            ->set('values.chat_suggestions_ro', "  Întrebare nouă  \n\nAm nevoie de un tehnician\n")
            ->call('save')->assertHasNoErrors();
        $this->assertSame("Întrebare nouă\nAm nevoie de un tehnician", setting('chat_suggestions_ro'));

        Livewire::actingAs($admin)->test(Settings::class)
            ->set('values.site_name', 'Kazinst')->set('values.phone_main', '+373 22 866 877')
            ->set('values.chat_suggestions_ru', implode("\n", array_map(fn ($i) => "Вопрос {$i}", range(1, 9))))
            ->call('save')->assertHasErrors('values.chat_suggestions_ru');
    }
}
