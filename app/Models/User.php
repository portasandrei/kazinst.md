<?php

namespace App\Models;

use App\Enums\Role;
use App\Notifications\AdminInvite;
use App\Notifications\AdminResetPassword;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Languages of the admin panel; English is the default. */
    public const ADMIN_LOCALES = ['en' => 'English', 'ro' => 'Română'];

    protected $fillable = ['name', 'chat_name', 'email', 'password', 'role', 'is_active', 'admin_locale'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['admin_locale' => 'en', 'is_super_admin' => false];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'is_super_admin' => 'boolean',
        ];
    }

    public function hasAbility(string $ability): bool
    {
        return $this->is_active && $this->role->can($ability);
    }

    /**
     * How visitors see this user's chat replies: the user's own chat name, else the site-wide name from
     * Admin → Settings → Chat (per language), else "First name · Kazinst consultant".
     */
    public function chatDisplayName(): string
    {
        return trim((string) $this->chat_name)
            ?: trim((string) setting_localized('chat_operator_name'))
            ?: explode(' ', trim($this->name))[0].' · '.__('shop.chat_operator');
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
    }

    /**
     * Makes sure exactly one super admin exists. An existing super admin is kept as is (its email may have
     * been changed in the database); otherwise the account with $email is promoted, or created with a random
     * password that its owner replaces through "Forgot password".
     */
    public static function ensureSuperAdmin(string $email): self
    {
        if ($super = self::where('is_super_admin', true)->first()) {
            return $super;
        }
        $email = mb_strtolower(trim($email));
        $user = self::firstOrNew(['email' => $email], ['name' => 'Super Admin', 'password' => Str::password(32)]);
        $user->forceFill(['role' => Role::Admin, 'is_active' => true, 'is_super_admin' => true])->save();

        return $user;
    }

    /** First admin screen this user may open: the dashboard, else the first allowed section (chat operators: Chats). */
    public function adminHome(): string
    {
        foreach (['dashboard' => 'admin.dashboard', 'chats' => 'admin.chats', 'orders' => 'admin.orders', 'leads' => 'admin.leads', 'messages' => 'admin.messages'] as $ability => $route) {
            if ($this->hasAbility($ability)) {
                return route($route);
            }
        }

        return route('login');
    }

    /**
     * Emails a "set your password" link (valid 3 days, see auth.passwords.invites). Returns the broker
     * status: Password::RESET_LINK_SENT, or Password::RESET_THROTTLED when a link went out under a minute ago.
     */
    public function sendInvite(): string
    {
        $broker = Password::broker('invites');
        if ($broker->getRepository()->recentlyCreatedToken($this)) {
            return Password::RESET_THROTTLED;
        }
        $token = $broker->createToken($this);
        $this->notify((new AdminInvite($token))->locale($this->admin_locale ?: 'en'));

        return Password::RESET_LINK_SENT;
    }

    /** Reset links point to the admin reset page and use the user's admin language. */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify((new AdminResetPassword($token))->locale($this->admin_locale ?: 'en'));
    }
}
