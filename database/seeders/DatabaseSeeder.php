<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Creates one account per role. Emails/passwords come from .env (SEED_*),
     * so no credentials live in the repository.
     */
    public function run(): void
    {
        $accounts = [
            [Role::Admin, 'Administrator', env('SEED_ADMIN_EMAIL', 'admin@kazinst.test'), env('SEED_ADMIN_PASSWORD')],
            [Role::Manager, 'Manager Magazin', env('SEED_MANAGER_EMAIL', 'manager@kazinst.test'), env('SEED_MANAGER_PASSWORD')],
            [Role::Editor, 'Editor Conținut', env('SEED_EDITOR_EMAIL', 'editor@kazinst.test'), env('SEED_EDITOR_PASSWORD')],
        ];

        foreach ($accounts as [$role, $name, $email, $password]) {
            if (User::where('email', $email)->exists()) {
                continue;
            }
            $password = $password ?: Str::password(16);
            User::create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => $role, 'is_active' => true]);
            $this->command?->info("Created {$role->value}: {$email}".(env('SEED_'.strtoupper($role->value).'_PASSWORD') ? '' : ' (random password — reset it in Admin → Utilizatori)'));
        }

        if ($email = config('shop.super_admin_email')) {
            User::ensureSuperAdmin($email);
        }

        $this->call([SlideSeeder::class, PageContentSeeder::class, BlogSeeder::class, PrivacyPolicySeeder::class]);
    }
}
