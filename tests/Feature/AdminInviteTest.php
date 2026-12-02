<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Chats;
use App\Livewire\Admin\Users;
use App\Models\User;
use App\Notifications\AdminInvite;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

class AdminInviteTest extends ShopTestCase
{
    public function test_chat_operator_sees_only_the_chats(): void
    {
        $chat = $this->user(Role::Chat);

        $this->actingAs($chat)->get('/admin')->assertRedirect(route('admin.chats'));
        $this->actingAs($chat)->get('/admin/conversatii')->assertOk()->assertDontSee(route('admin.orders'));
        foreach (['/admin/produse', '/admin/comenzi', '/admin/lead-uri', '/admin/mesaje', '/admin/utilizatori', '/admin/setari'] as $path) {
            $this->actingAs($chat)->get($path)->assertForbidden();
        }
        config(['shop.openai.key' => null]);
        Livewire::actingAs($chat)->test(Chats::class)->assertOk()->assertDontSee('OPENAI_API_KEY');
        Livewire::actingAs($this->user(Role::Admin))->test(Chats::class)->assertSee('OPENAI_API_KEY');
    }

    public function test_chat_operator_signs_in_to_the_chats(): void
    {
        User::factory()->create(['email' => 'ana@kazinst.md', 'password' => 'Parola-12345', 'role' => Role::Chat, 'is_active' => true]);

        $this->post('/admin/login', ['email' => 'ana@kazinst.md', 'password' => 'Parola-12345'])->assertRedirect(route('admin.chats'));
    }

    public function test_disabled_chat_operator_is_denied(): void
    {
        $chat = $this->user(Role::Chat);
        $chat->update(['is_active' => false]);

        $this->actingAs($chat)->get('/admin')->assertForbidden();
    }

    public function test_new_user_gets_a_set_password_link_and_sets_the_password(): void
    {
        Notification::fake();

        Livewire::actingAs($this->user(Role::Admin))->test(Users::class)
            ->call('create')
            ->set('name', 'Ana Popescu')
            ->set('email', 'Ana@Kazinst.md')
            ->set('role', 'chat')
            ->call('save')
            ->assertHasNoErrors();

        $user = User::where('email', 'ana@kazinst.md')->firstOrFail();
        $this->assertSame(Role::Chat, $user->role);

        $token = null;
        Notification::assertSentTo($user, AdminInvite::class, function (AdminInvite $n) use (&$token, $user) {
            $token = $n->token;
            $mail = $n->toMail($user);
            $this->assertStringContainsString('/admin/set-password/', $mail->actionUrl);

            return true;
        });

        auth()->logout(); // the new user opens the link, signed out
        $this->get(route('password.invite', ['token' => $token, 'email' => $user->email]))
            ->assertOk()->assertSee('name="password"', false)->assertSee(route('password.invite.update'), false);

        // A reset-password request cannot use the invite token.
        $this->post(route('password.update'), ['token' => $token, 'email' => $user->email, 'password' => 'Parola-noua-1', 'password_confirmation' => 'Parola-noua-1'])
            ->assertSessionHasErrors('email');

        $this->post(route('password.invite.update'), ['token' => $token, 'email' => $user->email, 'password' => 'Parola-noua-1', 'password_confirmation' => 'Parola-noua-1'])
            ->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('Parola-noua-1', $user->fresh()->password));

        // The link works only once.
        $this->post(route('password.invite.update'), ['token' => $token, 'email' => $user->email, 'password' => 'Alta-parola-2', 'password_confirmation' => 'Alta-parola-2'])
            ->assertSessionHasErrors('email');
    }

    public function test_invite_link_expires_after_three_days(): void
    {
        Notification::fake();
        $user = $this->user(Role::Editor);
        $user->sendInvite();
        $token = null;
        Notification::assertSentTo($user, AdminInvite::class, function (AdminInvite $n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->travel(4)->days();
        $this->post(route('password.invite.update'), ['token' => $token, 'email' => $user->email, 'password' => 'Parola-noua-1', 'password_confirmation' => 'Parola-noua-1'])
            ->assertSessionHasErrors('email');
    }

    public function test_password_is_required_without_the_link(): void
    {
        Livewire::actingAs($this->user(Role::Admin))->test(Users::class)
            ->call('create')
            ->set('name', 'Ion')
            ->set('email', 'ion@kazinst.md')
            ->set('sendInvite', false)
            ->call('save')
            ->assertHasErrors('password');
    }

    public function test_admin_resends_the_link_but_not_for_the_super_admin(): void
    {
        Notification::fake();
        $editor = $this->user(Role::Editor);
        $super = User::ensureSuperAdmin('owner@kazinst.md');

        Livewire::actingAs($this->user(Role::Admin))->test(Users::class)
            ->call('sendLink', $editor->id)
            ->call('sendLink', $super->id);

        Notification::assertSentTo($editor, AdminInvite::class);
        Notification::assertNotSentTo($super, AdminInvite::class);
    }

    public function test_password_fields_have_the_show_button(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('aria-controls="password"', false)->assertSee('Show password');
    }

    public function test_only_the_super_admin_deletes_users_and_never_themself(): void
    {
        app()->setLocale('en');
        $editor = $this->user(Role::Editor);
        $admin = $this->user(Role::Admin);
        $super = User::ensureSuperAdmin('owner@kazinst.md');

        Livewire::actingAs($admin)->test(Users::class)->assertDontSee('Delete user')->call('delete', $editor->id)->assertForbidden();
        $this->assertModelExists($editor);

        Livewire::actingAs($super->fresh())->test(Users::class)
            ->assertSee('Delete user '.$editor->name)
            ->assertDontSee('Delete user '.$super->name)
            ->call('delete', $super->id)
            ->call('delete', $editor->id);

        $this->assertModelExists($super);
        $this->assertModelMissing($editor);
    }
}
