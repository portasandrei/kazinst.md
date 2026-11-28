<?php

namespace App\Livewire\Shop;

use App\Livewire\Concerns\WithLocale;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Product;
use App\Services\ChatAssistant;
use App\Services\LeadService;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ChatWidget extends Component
{
    use WithLocale;

    public bool $open = false;

    /** Server-owned: cannot be tampered with from the browser (prevents reading other visitors' chats). */
    #[Locked]
    public ?string $sessionId = null;

    public string $input = '';

    /** Contact form shown inside the chat (set by the assistant or the "call me" button). */
    #[Locked]
    public ?array $form = null;

    public string $leadName = '';

    public string $leadPhone = '';

    public string $leadMessage = '';

    public bool $leadSent = false;

    public function mount(): void
    {
        $this->sessionId = session('chat_session_id');
        if ($this->sessionId && ! ChatSession::whereKey($this->sessionId)->exists()) {
            $this->sessionId = null;
        }
    }

    private function chatSession(): ChatSession
    {
        if ($this->sessionId && $s = ChatSession::find($this->sessionId)) {
            return $s;
        }
        $s = ChatSession::create(['locale' => app()->getLocale(), 'ip' => request()->ip(), 'page_url' => mb_substr((string) url()->previous(), 0, 250)]);
        $this->sessionId = $s->id;
        session(['chat_session_id' => $s->id]);

        return $s;
    }

    public function send(ChatAssistant $assistant): void
    {
        $text = trim(mb_substr($this->input, 0, 1000));
        if ($text === '') {
            return;
        }
        $key = 'chat:'.sha1((string) request()->ip());
        if (RateLimiter::tooManyAttempts($key, 30)) {
            $this->addError('input', __('shop.too_many'));

            return;
        }
        RateLimiter::hit($key, 600);

        $session = $this->chatSession();
        if ($session->message_count >= config('shop.openai.max_messages_per_session')) {
            $this->form = ['type' => 'consultation', 'summary' => $text, 'product_id' => null];

            return;
        }
        $this->input = '';
        $reply = $assistant->reply($session, $text);

        ChatMessage::create(['chat_session_id' => $session->id, 'role' => 'user', 'content' => $text]);
        ChatMessage::create(['chat_session_id' => $session->id, 'role' => 'assistant', 'content' => $reply['text'] ?: '…', 'products' => $reply['products'] ?: null]);
        $session->increment('message_count', 2);

        if ($reply['form'] && ! $this->leadSent) {
            $this->form = $reply['form'];
            $this->leadMessage = $reply['form']['summary'];
        }
    }

    public function askContact(): void
    {
        $this->form = ['type' => 'consultation', 'summary' => '', 'product_id' => null];
        $this->leadSent = false;
    }

    public function submitLead(LeadService $leads): void
    {
        $this->validate([
            'leadName' => LeadService::rules()['name'],
            'leadPhone' => LeadService::rules()['phone'],
            'leadMessage' => LeadService::rules()['message'],
        ]);
        $session = $this->chatSession();
        $productId = $this->form['product_id'] ?? null;
        $leads->capture([
            'name' => $this->leadName, 'phone' => $this->leadPhone, 'message' => $this->leadMessage,
            'type' => $this->form['type'] ?? 'consultation',
            'product_id' => $productId && Product::whereKey($productId)->exists() ? $productId : null,
            'source' => 'chat', 'chat_session_id' => $session->id, 'page_url' => $session->page_url,
        ], request()->ip(), 'leadPhone');
        ChatMessage::create(['chat_session_id' => $session->id, 'role' => 'assistant', 'content' => __('shop.lead_thanks')]);
        $this->leadSent = true;
        $this->form = null;
        $this->reset('leadName', 'leadPhone', 'leadMessage');
    }

    /** Starts over: the next message opens a new conversation. The old one stays in Admin → Conversații chat. */
    public function restart(): void
    {
        session()->forget('chat_session_id');
        $this->sessionId = null;
        $this->form = null;
        $this->leadSent = false;
        $this->reset('input', 'leadName', 'leadPhone', 'leadMessage');
        $this->resetErrorBag();
    }

    public function render()
    {
        $messages = $this->sessionId ? ChatMessage::where('chat_session_id', $this->sessionId)->orderBy('id')->get() : collect();
        $ids = $messages->pluck('products')->filter()->flatten()->unique();
        $products = $ids->isNotEmpty() ? Product::with('categories')->whereIn('id', $ids)->get()->keyBy('id') : collect();

        return view('livewire.shop.chat-widget', [
            'messages' => $messages,
            'products' => $products,
            'greeting' => setting('chat_greeting_'.app()->getLocale(), __('shop.chat_greeting')),
            'enabled' => setting('chat_enabled', '1') === '1',
        ]);
    }
}
