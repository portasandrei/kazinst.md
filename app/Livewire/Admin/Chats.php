<?php

namespace App\Livewire\Admin;

use App\Models\ChatSession;
use Livewire\Attributes\Title;
use Livewire\WithPagination;

#[Title('Chat conversations')]
class Chats extends AdminComponent
{
    use WithPagination;

    protected string $ability = 'chats';

    public ?string $openId = null;

    public function open(string $id): void
    {
        $this->openId = ChatSession::whereKey($id)->value('id');
    }

    public function render()
    {
        return view('livewire.admin.chats', [
            'sessions' => ChatSession::with('lead')->where('message_count', '>', 0)
                ->withCount('messages')->latest('updated_at')->paginate(30),
            'current' => $this->openId ? ChatSession::with(['messages', 'lead'])->find($this->openId) : null,
            'aiEnabled' => (bool) config('shop.openai.key'),
        ]);
    }
}
