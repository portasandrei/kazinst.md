<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Base for every admin screen. The ability is re-checked on every Livewire request
 * (initial render and each update), not only by the route middleware.
 */
#[Layout('components.layouts.admin')]
abstract class AdminComponent extends Component
{
    /** Ability from App\Enums\Role required to use this screen. */
    protected string $ability = 'dashboard';

    /** Runs on every request to the component (mount and every update). */
    public function boot(): void
    {
        abort_unless($this->user()?->hasAbility($this->ability), 403);
    }

    protected function user(): ?User
    {
        return auth()->user();
    }

    protected function authorizeAbility(string $ability): void
    {
        abort_unless($this->user()?->hasAbility($ability), 403);
    }

    protected function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('toast', message: $message, type: $type);
    }
}
