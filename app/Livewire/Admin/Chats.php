<?php

namespace App\Livewire\Admin;

use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Lead;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Chat conversations: read them, and answer the visitor as a person.
 * The first reply pauses the AI for that conversation; "Hand back to AI" resumes it.
 */
#[Title('Chat conversations')]
class Chats extends AdminComponent
{
    use WithPagination;

    protected string $ability = 'chats';

    #[Url(as: 'chat', except: null)]
    public ?string $openId = null;

    /** '' = all, 'unread' = new visitor messages, 'operator' = answered by a person. */
    #[Url(except: '')]
    public string $filter = '';

    public string $reply = '';

    /** The signed-in user's name as shown to visitors. */
    public string $chatName = '';

    public function mount(): void
    {
        $this->chatName = (string) $this->user()->chat_name;
        if ($this->openId) {
            $this->open($this->openId);
        }
    }

    public function open(string $id): void
    {
        $session = ChatSession::findOrFail($id);
        $this->openId = $session->id;
        $this->reply = '';
        $this->resetValidation();
        $session->forceFill(['admin_read_at' => now()])->save();
    }

    public function send(): void
    {
        $this->validate(['reply' => ['required', 'string', 'max:2000']]);
        $session = ChatSession::findOrFail($this->openId);

        ChatMessage::create([
            'chat_session_id' => $session->id, 'role' => 'operator', 'user_id' => $this->user()->id,
            'content' => trim(strip_tags($this->reply)),
        ]);
        $session->forceFill([
            'operator_active' => true, 'operator_id' => $this->user()->id,
            'message_count' => $session->message_count + 1, 'admin_read_at' => now(),
        ])->save();

        $this->reply = '';
    }

    /** Saves the name visitors see next to this user's replies (empty = first name + "Kazinst consultant"). */
    public function saveChatName(): void
    {
        $this->validate(['chatName' => ['nullable', 'string', 'max:60']]);
        $this->user()->forceFill(['chat_name' => trim(strip_tags($this->chatName)) ?: null])->save();
        $this->toast(__('Chat name saved.'));
    }

    /** Pauses the AI so only people answer, or hands the conversation back to the AI. */
    public function setOperator(bool $active): void
    {
        ChatSession::findOrFail($this->openId)->forceFill([
            'operator_active' => $active, 'operator_id' => $active ? $this->user()->id : null,
        ])->save();
        $this->toast($active ? __('The AI is paused; you answer this chat.') : __('The AI answers this chat again.'));
    }

    /** Deletes a conversation and its messages. A lead created from it is kept (only the link is removed). */
    public function delete(string $id): void
    {
        $session = ChatSession::findOrFail($id);
        DB::transaction(function () use ($session) {
            Lead::where('chat_session_id', $session->id)->update(['chat_session_id' => null]);
            $session->messages()->delete();
            $session->delete();
        });
        if ($this->openId === $id) {
            $this->openId = null;
            $this->reply = '';
        }
        $this->toast(__('Conversation deleted.'));
    }

    /** Polled every few seconds: new visitor messages in the open chat count as read. */
    public function refresh(): void
    {
        if ($this->openId) {
            ChatSession::whereKey($this->openId)->update(['admin_read_at' => now()]);
        }
    }

    public function render()
    {
        $sessions = ChatSession::with('lead')->where('message_count', '>', 0)
            ->when($this->filter === 'unread', fn ($q) => $q->unread())
            ->when($this->filter === 'operator', fn ($q) => $q->where('operator_active', true))
            ->withCount('messages')->latest('updated_at')->paginate(30);

        return view('livewire.admin.chats', [
            'sessions' => $sessions,
            'current' => $this->openId ? ChatSession::with(['messages.author:id,name,chat_name', 'lead', 'operator:id,name'])->find($this->openId) : null,
            'unreadCount' => ChatSession::where('message_count', '>', 0)->unread()->count(),
            'aiEnabled' => (bool) config('shop.openai.key'),
        ]);
    }
}
