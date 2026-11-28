<?php

namespace App\Livewire\Shop;

use App\Livewire\Concerns\WithLocale;
use App\Services\ContactService;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Contact form on /contacte. Spam protection lives in ContactService (honeypot, time trap, rate limit, content checks). */
class ContactForm extends Component
{
    use WithLocale;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $subject = '';

    public string $message = '';

    /** Honeypot: hidden from people, bots fill it in. Named like a real field on purpose. */
    public string $website = '';

    /** When the form was shown; locked so the browser cannot change it. */
    #[Locked]
    public int $startedAt = 0;

    #[Locked]
    public string $pageUrl = '';

    public bool $sent = false;

    public function mount(): void
    {
        $this->startedAt = now()->timestamp;
        $this->pageUrl = url()->current();
    }

    public function submit(ContactService $contacts): void
    {
        $data = $this->validate(ContactService::rules());

        $contacts->receive($data, [
            'honeypot' => $this->website,
            'started_at' => $this->startedAt,
            'ip' => (string) request()->ip(),
            'user_agent' => request()->userAgent(),
            'page_url' => $this->pageUrl,
        ]);

        $this->reset('name', 'email', 'phone', 'subject', 'message', 'website');
        $this->startedAt = now()->timestamp;
        $this->sent = true;
    }

    public function again(): void
    {
        $this->sent = false;
    }

    public function render()
    {
        return view('livewire.shop.contact-form');
    }
}
