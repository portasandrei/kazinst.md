<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\WithTable;
use App\Models\ContactMessage;
use App\Services\ContactService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

#[Title('Contact messages')]
class ContactMessages extends AdminComponent
{
    use WithTable;

    protected string $ability = 'messages';

    /** '' = inbox (everything except spam), or one status. */
    #[Url(except: '')]
    public string $status = '';

    public ?int $openId = null;

    protected function sortable(): array
    {
        return ['date' => 'created_at', 'status' => 'status'];
    }

    public function open(int $id): void
    {
        $this->openId = $id;
        ContactMessage::findOrFail($id)->markRead($this->user());
    }

    public function setStatus(int $id, string $status): void
    {
        validator(['status' => $status], ['status' => ['required', Rule::in(array_keys(ContactMessage::STATUSES))]])->validate();
        ContactMessage::findOrFail($id)->update(['status' => $status, 'spam_reason' => $status === 'spam' ? 'marcat manual' : null]);
        $this->toast(__('Status updated.'));
    }

    /** Sends the email again, e.g. after fixing the address in Setări or for a message wrongly marked as spam. */
    public function resend(int $id, ContactService $contacts): void
    {
        $message = ContactMessage::findOrFail($id);
        $contacts->notify($message);
        $message->refresh()->mail_error
            ? $this->toast(__('The email could not be sent: :error', ['error' => $message->mail_error]), 'error')
            : $this->toast(__('The email was sent.'));
    }

    public function delete(int $id): void
    {
        ContactMessage::findOrFail($id)->delete();
        $this->openId = $this->openId === $id ? null : $this->openId;
        $this->toast(__('Message deleted.'));
    }

    public function emptySpam(): void
    {
        $count = ContactMessage::where('status', 'spam')->delete();
        $this->toast(__(':count spam messages deleted.', ['count' => $count]));
    }

    public function render()
    {
        $q = ContactMessage::query()
            ->when($this->status === '', fn ($q) => $q->inbox(), fn ($q) => $q->where('status', $this->status))
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$this->search}%")
                ->orWhere('email', 'like', "%{$this->search}%")->orWhere('subject', 'like', "%{$this->search}%")
                ->orWhere('message', 'like', "%{$this->search}%")));

        return view('livewire.admin.contact-messages', [
            'messages' => $this->applySort($q, 'created_at')->paginate($this->perPage),
            'current' => $this->openId ? ContactMessage::with('reader')->find($this->openId) : null,
            'counts' => ContactMessage::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'destination' => implode(', ', notification_recipients('contact_email')),
        ]);
    }
}
