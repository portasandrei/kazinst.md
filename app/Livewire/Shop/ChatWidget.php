<?php

namespace App\Livewire\Shop;

use App\Livewire\Concerns\WithLocale;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Product;
use App\Rules\Phone;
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

    /** Intro step: the visitor's name and phone, asked before the first message (can be skipped). */
    public string $introName = '';

    public string $introPhone = '';

    /** True once the visitor gave their details or skipped the intro step. */
    public bool $introDone = false;

    /** Number of messages already shown, to scroll when new ones (e.g. an operator reply) arrive. */
    public int $seen = 0;

    public function mount(): void
    {
        $this->sessionId = session('chat_session_id');
        if ($this->sessionId && ! ChatSession::whereKey($this->sessionId)->exists()) {
            $this->sessionId = null;
        }
        $this->introDone = (bool) session('chat_intro_done') || $this->sessionId !== null;
    }

    /** Saves the visitor's name and phone (both optional) and opens the conversation. */
    public function saveIntro(): void
    {
        $this->validate([
            'introName' => ['nullable', 'string', 'max:120'],
            'introPhone' => ['nullable', 'string', 'max:30', new Phone],
        ]);
        $name = trim(strip_tags($this->introName));
        $phone = trim($this->introPhone);
        if ($name !== '' || $phone !== '') {
            $this->chatSession()->update([
                'visitor_name' => $name ?: null,
                'visitor_phone' => $phone !== '' ? Phone::normalize($phone) : null,
            ]);
            // Pre-fill the call-back form in the chat.
            $this->leadName = $name;
            $this->leadPhone = $phone;
        }
        $this->finishIntro();
    }

    public function skipIntro(): void
    {
        $this->finishIntro();
    }

    private function finishIntro(): void
    {
        $this->introDone = true;
        session(['chat_intro_done' => true]);
        $this->resetValidation(['introName', 'introPhone']);
    }

    /** Called every few seconds while the chat is open: shows operator replies as they arrive. */
    public function refreshMessages(): void
    {
        // Rendering re-reads the messages; the browser scrolls when the count grows.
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
        $this->introDone = true;
        session(['chat_intro_done' => true]);

        // A person from the shop is answering: keep the message for them, the AI stays quiet.
        if ($session->operator_active) {
            $this->input = '';
            ChatMessage::create(['chat_session_id' => $session->id, 'role' => 'user', 'content' => $text]);
            $session->forceFill(['message_count' => $session->message_count + 1, 'last_visitor_at' => now()])->save();

            return;
        }

        if ($session->message_count >= config('shop.openai.max_messages_per_session')) {
            $this->form = ['type' => 'consultation', 'summary' => $text, 'product_id' => null];

            return;
        }
        $this->input = '';
        $reply = $assistant->reply($session, $text);

        ChatMessage::create(['chat_session_id' => $session->id, 'role' => 'user', 'content' => $text]);
        ChatMessage::create(['chat_session_id' => $session->id, 'role' => 'assistant', 'content' => $reply['text'] ?: '…', 'products' => $reply['products'] ?: null]);
        $session->forceFill(['message_count' => $session->message_count + 2, 'last_visitor_at' => now()])->save();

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
        $this->seen = 0;
        $this->form = null;
        $this->leadSent = false;
        $this->reset('input', 'leadName', 'leadPhone', 'leadMessage');
        $this->resetErrorBag();
    }

    public function render()
    {
        $session = $this->sessionId ? ChatSession::find($this->sessionId) : null;
        $messages = $session ? ChatMessage::with('author:id,name,chat_name')->where('chat_session_id', $session->id)->orderBy('id')->get() : collect();
        $ids = $messages->pluck('products')->filter()->flatten()->unique();
        $products = $ids->isNotEmpty() ? Product::with('categories')->whereIn('id', $ids)->get()->keyBy('id') : collect();

        if ($messages->count() > $this->seen) {
            $this->seen = $messages->count();
            $this->dispatch('chat-scrolled');
        }

        $greeting = setting('chat_greeting_'.app()->getLocale(), __('shop.chat_greeting'));
        if ($session?->visitor_name) {
            $greeting = __('shop.chat_hello_name', ['name' => explode(' ', $session->visitor_name)[0]]).' '.$greeting;
        }

        return view('livewire.shop.chat-widget', [
            'messages' => $messages,
            'products' => $products,
            'operatorActive' => (bool) $session?->operator_active,
            'greeting' => $greeting,
            'enabled' => setting('chat_enabled', '1') === '1',
        ]);
    }
}
