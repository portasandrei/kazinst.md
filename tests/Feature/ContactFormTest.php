<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\ContactMessages;
use App\Livewire\Admin\Settings;
use App\Livewire\Shop\ChatWidget;
use App\Livewire\Shop\ContactForm;
use App\Mail\ContactMessageReceived;
use App\Models\ChatSession;
use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

class ContactFormTest extends ShopTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->travelTo(now()); // freeze the clock; the time trap compares timestamps
    }

    /** A filled-in form, opened long enough ago to pass the time trap. */
    private function form(array $fields = [])
    {
        $form = Livewire::test(ContactForm::class);
        foreach ($fields + ['name' => 'Ion Popescu', 'email' => 'Ion@Example.com', 'phone' => '069 123 456', 'subject' => 'Ofertă centrală', 'message' => 'Bună ziua, aș dori o ofertă pentru o centrală de 24 kW.'] as $k => $v) {
            $form->set($k, $v);
        }
        $this->travel(10)->seconds();

        return $form;
    }

    public function test_contact_page_shows_form_and_contact_details(): void
    {
        Page::create(['slug' => 'contacte', 'title' => ['ro' => 'Contacte', 'ru' => 'Контакты']]);

        $this->get('/contacte')->assertOk()->assertSeeLivewire(ContactForm::class)->assertSee('Trimite mesajul')->assertSee('id="c-website"', false);
        $this->get('/ru/contacte')->assertOk()->assertSee('Отправить сообщение')->assertSee('Кишинев');
    }

    public function test_message_is_saved_and_emailed_to_configured_addresses_with_subject(): void
    {
        Setting::put('contact_email', 'vanzari@kazinst.test, service@kazinst.test');
        Setting::put('contact_subject', '[{site}] {subject} — {name}');

        $this->form()->call('submit')->assertHasNoErrors()->assertSet('sent', true)->assertSet('name', '');

        $msg = ContactMessage::sole();
        $this->assertSame('ion@example.com', $msg->email);
        $this->assertSame('new', $msg->status);
        $this->assertNotNull($msg->mailed_at);
        Mail::assertSent(ContactMessageReceived::class, function (ContactMessageReceived $mail) {
            return $mail->hasTo('vanzari@kazinst.test') && $mail->hasTo('service@kazinst.test')
                && $mail->hasReplyTo('ion@example.com') && $mail->subjectLine() === '[Kazinst] Ofertă centrală — Ion Popescu';
        });
    }

    public function test_without_contact_recipients_the_message_goes_only_to_info(): void
    {
        Setting::put('email', 'public@kazinst.test'); // the shop's public email is not a recipient

        $this->form()->call('submit')->assertHasNoErrors();

        Mail::assertSent(ContactMessageReceived::class, fn (ContactMessageReceived $mail) => $mail->hasTo('info@kazinst.md')
            && ! $mail->hasTo('public@kazinst.test'));
    }

    public function test_honeypot_and_too_fast_submissions_are_dropped_silently(): void
    {
        $this->form(['website' => 'http://spam.example'])->call('submit')->assertSet('sent', true);

        $fast = Livewire::test(ContactForm::class)->set('name', 'Bot')->set('email', 'bot@example.com')->set('message', 'Fast message from a bot');
        $fast->call('submit')->assertSet('sent', true);

        $this->assertSame(0, ContactMessage::count());
        Mail::assertNothingSent();
    }

    public function test_link_spam_is_stored_as_spam_without_email(): void
    {
        $this->form(['message' => 'Cheap SEO http://a.example http://b.example http://c.example'])->call('submit')->assertSet('sent', true);

        $this->assertSame('spam', ContactMessage::sole()->status);
        $this->assertSame('too many links', ContactMessage::sole()->spam_reason);
        Mail::assertNothingSent();
    }

    public function test_validation_and_rate_limit(): void
    {
        Livewire::test(ContactForm::class)->set('email', 'not-an-email')->set('message', 'scurt')->call('submit')
            ->assertHasErrors(['name' => 'required', 'email', 'message' => 'min']);

        for ($i = 0; $i < 5; $i++) {
            $this->form()->call('submit')->assertHasNoErrors();
        }
        $this->form()->call('submit')->assertHasErrors('message');
        $this->assertSame(5, ContactMessage::count());
    }

    public function test_admin_settings_validate_destination_emails(): void
    {
        Livewire::actingAs($this->user(Role::Admin))->test(Settings::class)
            ->set('values.site_name', 'Kazinst')->set('values.phone_main', '+373 22 866 877')
            ->set('values.contact_email', 'a@kazinst.test, nu-e-email')->call('save')->assertHasErrors('values.contact_email')
            ->set('values.contact_email', 'a@kazinst.test; b@kazinst.test')->set('values.contact_subject', 'Mesaj: {subject}')->call('save')->assertHasNoErrors();

        $this->assertSame('a@kazinst.test; b@kazinst.test', setting('contact_email'));

        // At most 10 recipients per list.
        $eleven = implode(', ', array_map(fn ($i) => "r{$i}@kazinst.test", range(1, 11)));
        Livewire::actingAs($this->user(Role::Admin))->test(Settings::class)
            ->set('values.site_name', 'Kazinst')->set('values.phone_main', '+373 22 866 877')
            ->set('values.order_email', $eleven)->call('save')->assertHasErrors('values.order_email');
    }

    public function test_admin_messages_page_lists_reads_and_manages_messages(): void
    {
        $this->form()->call('submit');
        $msg = ContactMessage::sole();

        $this->actingAs($this->user(Role::Editor))->get('/admin/mesaje')->assertOk()->assertSee('Ion Popescu');
        $this->actingAs($this->user(Role::Manager))->get('/admin/mesaje')->assertOk();

        $editor = $this->user(Role::Editor);
        Livewire::actingAs($editor)->test(ContactMessages::class)
            ->call('open', $msg->id)->assertSee('Ofertă centrală')
            ->call('setStatus', $msg->id, 'spam')
            ->call('setStatus', $msg->id, 'bogus')->assertHasErrors('status');
        $this->assertSame('spam', $msg->fresh()->status);
        $this->assertSame($editor->id, $msg->fresh()->read_by);

        Livewire::actingAs($editor)->test(ContactMessages::class)->set('status', 'spam')->call('emptySpam');
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_chat_restart_starts_a_new_conversation(): void
    {
        $old = ChatSession::create(['locale' => 'ro']);
        session(['chat_session_id' => $old->id]);

        Livewire::test(ChatWidget::class)->assertSet('sessionId', $old->id)->call('restart')->assertSet('sessionId', null)->assertSet('form', null);

        $this->assertNull(session('chat_session_id'));
        $this->assertNotNull($old->fresh()); // kept for the admin
    }
}
