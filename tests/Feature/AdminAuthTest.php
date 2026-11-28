<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Middleware\SetAdminLocale;
use App\Livewire\Admin\Users;
use App\Models\User;
use App\Notifications\AdminResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

class AdminAuthTest extends ShopTestCase
{
    public function test_admin_is_english_by_default_and_switches_to_romanian(): void
    {
        $user = $this->user(Role::Admin);

        $this->actingAs($user)->get('/admin')->assertOk()->assertSee('Dashboard')->assertSee('lang="en"', false);

        $this->actingAs($user)->post('/admin/language/ro')->assertRedirect();
        $this->assertSame('ro', $user->fresh()->admin_locale);
        $this->actingAs($user->fresh())->get('/admin/setari')->assertOk()->assertSee('Setări')->assertSee('Salvează setările');

        $this->actingAs($user)->post('/admin/language/de')->assertSessionHasErrors('locale');
    }

    public function test_livewire_updates_keep_the_admin_language(): void
    {
        $user = $this->user(Role::Admin);
        $user->forceFill(['admin_locale' => 'ro'])->save();

        $this->assertContains(SetAdminLocale::class, Livewire::getPersistentMiddleware());
        $this->actingAs($user)->get('/admin/utilizatori')->assertOk()->assertSee('Utilizatori')->assertSee('lang="ro"', false);
    }

    public function test_sign_in_page_language_and_login_by_email(): void
    {
        $this->post('/admin/language/ro');
        $this->get('/admin/login')->assertOk()->assertSee('Ați uitat parola?');

        $user = $this->user(Role::Editor);
        $user->forceFill(['email' => 'editor@kazinst.test', 'password' => 'Parola-sigura-123'])->save();
        $this->post('/admin/login', ['email' => 'Editor@Kazinst.test', 'password' => 'Parola-sigura-123'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_forgot_password_sends_link_without_revealing_accounts(): void
    {
        Notification::fake();
        $user = $this->user(Role::Manager);
        $user->forceFill(['email' => 'manager@kazinst.test'])->save();

        $this->post('/admin/forgot-password', ['email' => 'manager@kazinst.test'])->assertSessionHas('status');
        $this->post('/admin/forgot-password', ['email' => 'nobody@kazinst.test'])->assertSessionHas('status')->assertSessionHasNoErrors();

        Notification::assertSentTo($user, AdminResetPassword::class, function (AdminResetPassword $n) use ($user) {
            $mail = $n->toMail($user);

            return str_contains($mail->actionUrl, '/admin/reset-password/') && str_contains($mail->actionUrl, 'manager%40kazinst.test');
        });
        Notification::assertSentTimes(AdminResetPassword::class, 1);
    }

    public function test_reset_password_with_a_valid_token(): void
    {
        $user = $this->user(Role::Editor);
        $user->forceFill(['email' => 'editor@kazinst.test'])->save();
        $token = Password::createToken($user);

        $this->get("/admin/reset-password/{$token}?email=editor@kazinst.test")->assertOk()->assertSee('Choose a new password');
        $this->post('/admin/reset-password', ['token' => $token, 'email' => 'editor@kazinst.test', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');
        $this->post('/admin/reset-password', ['token' => $token, 'email' => 'editor@kazinst.test', 'password' => 'Noua-parola-2026', 'password_confirmation' => 'Noua-parola-2026'])
            ->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('Noua-parola-2026', $user->fresh()->password));

        $this->post('/admin/reset-password', ['token' => 'wrong', 'email' => 'editor@kazinst.test', 'password' => 'Alta-parola-2026', 'password_confirmation' => 'Alta-parola-2026'])
            ->assertSessionHasErrors('email');
    }

    public function test_super_admin_is_created_once_and_protected(): void
    {
        config(['shop.super_admin_email' => 'owner@kazinst.test']);
        $this->artisan('kazinst:super-admin')->assertSuccessful();
        $super = User::where('is_super_admin', true)->sole();
        $this->assertSame('owner@kazinst.test', $super->email);
        $this->assertSame(Role::Admin, $super->role);

        // Email changed in the database: the flag stays, a second run creates nothing.
        $super->forceFill(['email' => 'new-owner@kazinst.test'])->save();
        $this->artisan('kazinst:super-admin')->assertSuccessful();
        $this->assertSame(1, User::where('is_super_admin', true)->count());
        $this->assertSame('new-owner@kazinst.test', User::where('is_super_admin', true)->value('email'));

        // Another administrator cannot edit, demote or disable the super admin.
        Livewire::actingAs($this->user(Role::Admin))->test(Users::class)
            ->call('edit', $super->id)->set('isActive', false)->call('save')->assertHasErrors('email');
        $this->assertTrue($super->fresh()->is_active);

        // The super admin cannot demote themself either.
        Livewire::actingAs($super->fresh())->test(Users::class)
            ->call('edit', $super->id)->set('role', Role::Editor->value)->call('save')->assertHasErrors('role');
        $this->assertSame(Role::Admin, $super->fresh()->role);
    }
}
