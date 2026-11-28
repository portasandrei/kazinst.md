<?php

namespace App\Livewire\Shop;

use App\Livewire\Concerns\WithLocale;
use App\Models\Lead;
use App\Services\LeadService;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** "Request a call / service" modal. Opened from anywhere via the `open-lead` browser event. */
class LeadForm extends Component
{
    use WithLocale;

    public bool $open = false;

    public string $name = '';

    public string $phone = '';

    public string $type = 'consultation';

    public string $message = '';

    public ?int $productId = null;

    #[Locked]
    public string $pageUrl = '';

    public bool $sent = false;

    #[On('open-lead')]
    public function show(?string $type = null, ?int $productId = null, ?string $message = null): void
    {
        $this->resetErrorBag();
        $this->sent = false;
        $this->type = array_key_exists((string) $type, Lead::TYPES) ? $type : 'consultation';
        $this->productId = $productId;
        $this->message = mb_substr((string) $message, 0, 500);
        $this->pageUrl = (string) url()->previous();
        $this->open = true;
    }

    public function submit(LeadService $leads): void
    {
        $this->validate([...LeadService::rules(), 'type' => 'required|in:'.implode(',', array_keys(Lead::TYPES)), 'productId' => 'nullable|integer|exists:products,id']);

        $leads->capture([
            'name' => $this->name, 'phone' => $this->phone, 'message' => $this->message, 'type' => $this->type,
            'product_id' => $this->productId, 'source' => 'form', 'page_url' => $this->pageUrl,
        ], request()->ip());

        $this->reset('name', 'phone', 'message');
        $this->sent = true;
    }

    public function render()
    {
        return view('livewire.shop.lead-form');
    }
}
