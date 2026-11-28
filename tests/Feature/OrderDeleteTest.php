<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Orders;
use App\Models\Order;
use App\Models\StockMovement;
use Livewire\Livewire;

class OrderDeleteTest extends ShopTestCase
{
    private function order(array $product): array
    {
        $p = $this->product($product + ['regular_price' => 100]);
        $p->forceFill(['total_sales' => 5])->save();
        $order = Order::create(['number' => 'KZ-TEST-'.$p->id, 'customer_name' => 'Ion', 'customer_phone' => '+37369123456', 'customer_email' => 'ion@kazinst.test', 'total' => 200]);
        $order->items()->create(['product_id' => $p->id, 'name' => 'X', 'price' => 100, 'qty' => 2, 'total' => 200]);

        return [$order, $p];
    }

    public function test_delete_with_restock_returns_quantities(): void
    {
        [$order, $p] = $this->order(['manage_stock' => true, 'stock_qty' => 3]);

        Livewire::actingAs($this->user(Role::Manager))->test(Orders::class)
            ->call('open', $order->id)->call('delete', $order->id, true)->assertSet('openId', null);

        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
        $this->assertDatabaseMissing('order_items', ['order_id' => $order->id]);
        $this->assertSame(5, $p->fresh()->stock_qty);
        $this->assertSame(3, $p->fresh()->total_sales);
        $this->assertSame('order_deleted', StockMovement::where('product_id', $p->id)->latest('id')->value('reason'));
    }

    public function test_delete_without_restock_keeps_stock(): void
    {
        [$order, $p] = $this->order(['manage_stock' => true, 'stock_qty' => 3]);

        Livewire::actingAs($this->user(Role::Admin))->test(Orders::class)->call('delete', $order->id, false);

        $this->assertNull(Order::find($order->id));
        $this->assertSame(3, $p->fresh()->stock_qty);
    }

    public function test_editors_cannot_delete_orders(): void
    {
        [$order] = $this->order([]);

        $this->actingAs($this->user(Role::Editor))->get('/admin/comenzi')->assertForbidden();
        $this->assertNotNull(Order::find($order->id));
    }
}
