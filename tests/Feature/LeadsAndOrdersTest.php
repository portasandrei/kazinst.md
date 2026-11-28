<?php

namespace Tests\Feature;

use App\Livewire\Shop\CartPage;
use App\Livewire\Shop\LeadForm;
use App\Models\Lead;
use App\Models\Order;
use App\Services\Cart;
use App\Services\HtmlSanitizer;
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
        $p = $this->product(['regular_price' => 500, 'manage_stock' => true, 'stock_qty' => 5]);
        app(Cart::class)->add($p->id, 2);

        Livewire::test(CartPage::class)
            ->set('name', 'Maria')->set('phone', '069123456')->set('delivery', 'pickup')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::with('items')->sole();
        $this->assertEquals(1000, (float) $order->total);
        $this->assertSame(2, $order->items->first()->qty);
        $this->assertSame(3, $p->fresh()->stock_qty);
        $this->assertSame(0, app(Cart::class)->count());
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
