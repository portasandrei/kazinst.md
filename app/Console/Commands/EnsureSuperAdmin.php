<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Creates or promotes the super-admin account.
 *
 *   php artisan kazinst:super-admin                 # uses SUPER_ADMIN_EMAIL from .env
 *   php artisan kazinst:super-admin --email=x@y.md  # explicit address
 *
 * Does nothing when a super admin already exists. To move the role to another address later,
 * change the email of that user directly in the users table.
 */
class EnsureSuperAdmin extends Command
{
    protected $signature = 'kazinst:super-admin {--email= : Email of the super admin (default: SUPER_ADMIN_EMAIL)}';

    protected $description = 'Create or promote the protected super-admin account';

    public function handle(): int
    {
        $email = (string) ($this->option('email') ?: config('shop.super_admin_email'));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Set SUPER_ADMIN_EMAIL in .env or pass --email.');

            return self::INVALID;
        }

        $existed = User::where('is_super_admin', true)->exists();
        $user = User::ensureSuperAdmin($email);
        $this->info($existed
            ? "A super admin already exists (user #{$user->id}); nothing changed."
            : "Super admin set: user #{$user->id}. Use \"Forgot password\" on the sign-in page to choose a password.");

        return self::SUCCESS;
    }
}
