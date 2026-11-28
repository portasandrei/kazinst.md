<?php

namespace App\Livewire\Concerns;

/** Keeps the page locale on Livewire update requests (which are sent outside the /ru URL prefix). */
trait WithLocale
{
    public string $locale = 'ro';

    public function mountWithLocale(): void
    {
        $this->locale = app()->getLocale();
    }

    public function hydrateWithLocale(): void
    {
        if (in_array($this->locale, config('shop.locales'), true)) {
            app()->setLocale($this->locale);
        }
    }
}
