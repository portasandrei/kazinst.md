<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Products\Edit;
use App\Livewire\Admin\Stock;
use Livewire\Livewire;

class AdminAccessTest extends ShopTestCase
{
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/produse')->assertRedirect('/admin/login');
    }

    public function test_role_matrix_for_admin_screens(): void
    {
        $matrix = [
            // path => [admin, manager, editor]
            '/admin' => [200, 200, 200],
            '/admin/produse' => [200, 200, 200],
            '/admin/stocuri' => [200, 200, 403],
            '/admin/comenzi' => [200, 200, 403],
            '/admin/pagini' => [200, 403, 200],
            '/admin/lead-uri' => [200, 200, 200],
            '/admin/utilizatori' => [200, 403, 403],
            '/admin/setari' => [200, 403, 403],
        ];
        $users = [$this->user(Role::Admin), $this->user(Role::Manager), $this->user(Role::Editor)];

        foreach ($matrix as $path => $codes) {
            foreach ($users as $i => $user) {
                $this->actingAs($user)->get($path)->assertStatus($codes[$i]);
            }
        }
    }

    public function test_inactive_user_is_denied(): void
    {
        $user = $this->user(Role::Admin);
        $user->update(['is_active' => false]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_editor_cannot_change_price_through_product_form(): void
    {
        $p = $this->product(['regular_price' => 1000]);
        $this->actingAs($this->user(Role::Editor));

        Livewire::test(Edit::class, ['product' => $p])
            ->set('form.regular_price', '1')
            ->set('form.seo_title.ro', 'Titlu nou')
            ->call('save')
            ->assertHasNoErrors();

        $p->refresh();
        $this->assertEquals(1000, (float) $p->regular_price);
        $this->assertSame('Titlu nou', $p->seo_title);
    }

    public function test_stock_editor_logs_movements(): void
    {
        $p = $this->product();
        $this->actingAs($this->user(Role::Manager));

        Livewire::test(Stock::class)->call('updateCell', $p->id, 'stock_qty', '7');

        $this->assertSame(7, $p->fresh()->stock_qty);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $p->id, 'change' => 7, 'qty_after' => 7]);
    }

    public function test_editor_cannot_call_stock_component(): void
    {
        $this->actingAs($this->user(Role::Editor));

        Livewire::test(Stock::class)->assertForbidden();
    }
}
