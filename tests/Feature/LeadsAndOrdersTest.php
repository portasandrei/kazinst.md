<?php

namespace Tests\Feature;

use App\Livewire\Shop\CartPage;
use App\Livewire\Shop\LeadForm;
use App\Mail\OrderPlaced;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Setting;
use App\Services\Cart;
use App\Services\HtmlSanitizer;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

class LeadsAndOrdersTest extends ShopTestCase
{
    public function test_lead_form_stores_normalized_lead(): void
    {
        Livewire::test(LeadForm::class)
            ->call('show', 'repair')
            ->set('name', 'Ion Popescu')
            ->set('phone', '+373 (69) 123-456')
            ->set('message', '<b>Centrala</b> nu pornește')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        $lead = Lead::sole();
        $this->assertSame('+37369123456', $lead->phone);
        $this->assertSame('repair', $lead->type);
        $this->assertSame('Centrala nu pornește', $lead->message);
    }

    public function test_lead_form_rejects_invalid_phone(): void
    {
        Livewire::test(LeadForm::class)->set('name', 'X')->set('phone', 'call me')->call('submit')->assertHasErrors('phone');
        $this->assertSame(0, Lead::count());
    }

    public function test_checkout_creates_order_and_decrements_managed_stock(): void
    {
        Mail::fake();
        $p = $this->product(['regular_price' => 500, 'manage_stock' => true, 'stock_qty' => 5]);
        app(Cart::class)->add($p->id, 2);

        Livewire::test(CartPage::class)
            ->set('name', 'Maria')->set('phone', '069123456')->set('email', 'maria@example.com')->set('delivery', 'pickup')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::with('items')->sole();
        $this->assertEquals(1000, (float) $order->total);
        $this->assertSame(2, $order->items->first()->qty);
        $this->assertSame(3, $p->fresh()->stock_qty);
        $this->assertSame(0, app(Cart::class)->count());
    }

    public function test_checkout_requires_name_and_phone_and_a_valid_email_only_if_given(): void
    {
        app(Cart::class)->add($this->product(['regular_price' => 100])->id, 1);

        Livewire::test(CartPage::class)->set('email', 'not-an-email')->call('placeOrder')
            ->assertHasErrors(['name' => 'required', 'phone' => 'required', 'email']);
        $this->assertSame(0, Order::count());

        Livewire::test(CartPage::class)->set('name', 'Maria')->set('phone', '069123456')->set('delivery', 'pickup')
            ->call('placeOrder')->assertHasNoErrors();
        $order = Order::sole();
        $this->assertNull($order->customer_email);
        $this->assertNotNull($order->admin_mailed_at); // the shop is still emailed
        $this->assertNull($order->customer_mailed_at);
    }

    public function test_without_order_recipients_the_order_goes_only_to_info(): void
    {
        Mail::fake();
        Setting::put('contact_email', 'vanzari@kazinst.test'); // contact form recipients are not used for orders
        app(Cart::class)->add($this->product(['regular_price' => 100])->id, 1);

        Livewire::test(CartPage::class)->set('name', 'Maria')->set('phone', '069123456')->set('delivery', 'pickup')
            ->call('placeOrder')->assertHasNoErrors();

        Mail::assertSent(OrderPlaced::class, fn (OrderPlaced $m) => $m->forShop && $m->hasTo('info@kazinst.md') && ! $m->hasTo('vanzari@kazinst.test'));
    }

    public function test_order_is_emailed_to_the_shop_and_the_customer_in_their_language(): void
    {
        Mail::fake();
        Setting::put('order_email', 'comenzi@kazinst.test, sef@kazinst.test');
        Setting::put('order_subject', 'Comandă {number} de la {name}');
        app()->setLocale('ru');
        app(Cart::class)->add($this->product(['regular_price' => 250])->id, 2);

        Livewire::test(CartPage::class)->set('name', 'Мария')->set('phone', '069123456')->set('email', 'Maria@Example.com')
            ->call('placeOrder')->assertHasNoErrors()->assertSee('maria@example.com');

        $order = Order::sole();
        Mail::assertSent(OrderPlaced::class, fn (OrderPlaced $m) => $m->forShop
            && $m->hasTo('comenzi@kazinst.test') && $m->hasTo('sef@kazinst.test') && $m->hasReplyTo('maria@example.com')
            && $m->subjectLine() === "Comandă {$order->number} de la Мария");
        Mail::assertSent(OrderPlaced::class, fn (OrderPlaced $m) => ! $m->forShop && $m->hasTo('maria@example.com') && $m->locale === 'ru');
        $this->assertNotNull($order->admin_mailed_at);
        $this->assertNotNull($order->customer_mailed_at);
        $this->assertNull($order->mail_error);

        // The customer email renders in Russian.
        app()->setLocale('ru');
        $html = (new OrderPlaced($order, false))->render();
        $this->assertStringContainsString('Здравствуйте, Мария!', $html);
        $this->assertStringContainsString($order->number, $html);
    }

    public function test_failed_email_keeps_the_order_and_records_the_error(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));
        app(Cart::class)->add($this->product(['regular_price' => 100])->id, 1);

        Livewire::test(CartPage::class)->set('name', 'Maria')->set('phone', '069123456')->set('email', 'maria@example.com')
            ->call('placeOrder')->assertHasNoErrors()->assertSet('placed', Order::sole()->number);

        $this->assertStringContainsString('SMTP down', Order::sole()->mail_error);
    }

    public function test_sanitizer_strips_scripts_and_event_handlers(): void
    {
        $clean = app(HtmlSanitizer::class)->clean('<p onclick="x()">Ok</p><script>alert(1)</script><a href="javascript:alert(1)">l</a>');

        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringContainsString('<p>Ok</p>', $clean);
    }
}
