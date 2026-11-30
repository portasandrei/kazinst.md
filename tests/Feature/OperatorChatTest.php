<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Chats;
use App\Livewire\Shop\ChatWidget;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Lead;
use App\Models\Setting;
use Livewire\Livewire;

class OperatorChatTest extends ShopTestCase
{
    public function test_intro_saves_name_and_phone_or_can_be_skipped(): void
    {
        Livewire::test(ChatWidget::class)->assertSee('Cum vă putem contacta?')
            ->set('introName', 'Ion Popescu')->set('introPhone', '069 123 456')->call('saveIntro')
            ->assertHasNoErrors()->assertSet('introDone', true)->assertSet('leadName', 'Ion Popescu')
            ->assertSee('Bună, Ion!');
        $session = ChatSession::sole();
        $this->assertSame('Ion Popescu', $session->visitor_name);
        $this->assertNotNull($session->visitor_phone);

        Livewire::test(ChatWidget::class)->call('restart'); // new conversation, intro already done in this browser session
        session()->forget('chat_intro_done');
        Livewire::test(ChatWidget::class)->call('skipIntro')->assertSet('introDone', true)->assertDontSee('Cum vă putem contacta?');
        $this->assertSame(1, ChatSession::count());

        Livewire::test(ChatWidget::class)->set('introPhone', 'nu e telefon')->call('saveIntro')->assertHasErrors('introPhone');
    }

    public function test_operator_reply_pauses_the_ai_and_reaches_the_visitor(): void
    {
        $widget = Livewire::test(ChatWidget::class)->call('skipIntro')->set('input', 'Boiler 80 litri')->call('send');
        $session = ChatSession::sole();
        $this->assertSame(2, $session->messages()->count()); // visitor + AI
        $this->assertTrue($session->fresh()->isUnread());

        $operator = $this->user(Role::Manager);
        $operator->forceFill(['chat_name' => 'Ana, consultant'])->save();
        Livewire::actingAs($operator)->test(Chats::class)
            ->call('open', $session->id)->set('reply', 'Bună ziua, vă sun imediat.')->call('send')->assertHasNoErrors();

        $session->refresh();
        $this->assertTrue($session->operator_active);
        $this->assertFalse($session->isUnread());

        $this->travel(2)->seconds();

        // The visitor sees the reply with the operator's chat name; the AI no longer answers.
        $widget->call('refreshMessages')->assertSee('Bună ziua, vă sun imediat.')->assertSee('Ana, consultant')
            ->set('input', 'Mulțumesc')->call('send');
        $this->assertSame(['user', 'assistant', 'operator', 'user'], ChatMessage::orderBy('id')->pluck('role')->all());
        $this->assertTrue($session->fresh()->isUnread());

        Livewire::actingAs($operator)->test(Chats::class)->call('open', $session->id)->call('setOperator', false);
        $this->assertFalse($session->fresh()->operator_active);
    }

    public function test_operator_sets_own_chat_name(): void
    {
        $user = $this->user(Role::Manager); // editors have no access to chats
        $user->forceFill(['name' => 'Maria Ionescu'])->save();
        $this->assertSame('Stanislav - Consultant Kazinst', $user->chatDisplayName()); // default from config

        // Site-wide name from Settings → Chat, per language.
        Setting::put('chat_operator_name', 'Echipa Kazinst');
        Setting::put('chat_operator_name_ru', 'Команда Kazinst');
        $this->assertSame('Echipa Kazinst', $user->chatDisplayName());
        app()->setLocale('ru');
        $this->assertSame('Команда Kazinst', $user->chatDisplayName());
        app()->setLocale('ro');

        Livewire::actingAs($user)->test(Chats::class)->set('chatName', 'Maria de la Kazinst')->call('saveChatName');
        $this->assertSame('Maria de la Kazinst', $user->fresh()->chatDisplayName());
    }

    public function test_admin_deletes_a_conversation_and_keeps_its_lead(): void
    {
        $session = ChatSession::create(['locale' => 'ro', 'message_count' => 1]);
        ChatMessage::create(['chat_session_id' => $session->id, 'role' => 'user', 'content' => 'Salut']);
        $lead = Lead::create(['name' => 'Ion', 'phone' => '+37369123456', 'type' => 'consultation', 'source' => 'chat', 'chat_session_id' => $session->id]);

        Livewire::actingAs($this->user(Role::Manager))->test(Chats::class)
            ->call('open', $session->id)->call('delete', $session->id)->assertSet('openId', null);

        $this->assertNull(ChatSession::find($session->id));
        $this->assertSame(0, ChatMessage::count());
        $this->assertNull($lead->fresh()->chat_session_id);
    }
}
