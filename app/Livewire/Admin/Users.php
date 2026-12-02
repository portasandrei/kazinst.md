<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Title;

#[Title('Users')]
class Users extends AdminComponent
{
    protected string $ability = 'admin';

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $chatName = '';

    public string $role = 'editor';

    public bool $isActive = true;

    public string $password = '';

    /** New users: email them a link to choose their own password instead of typing one here. */
    public bool $sendInvite = true;

    public bool $showForm = false;

    public function create(): void
    {
        $this->reset('editingId', 'name', 'email', 'password', 'chatName');
        $this->role = Role::Editor->value;
        $this->sendInvite = true;
        $this->isActive = true;
        $this->showForm = true;
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $u = User::findOrFail($id);
        $this->editingId = $u->id;
        $this->name = $u->name;
        $this->email = $u->email;
        $this->chatName = (string) $u->chat_name;
        $this->role = $u->role->value;
        $this->isActive = $u->is_active;
        $this->password = '';
        $this->sendInvite = false;
        $this->showForm = true;
        $this->resetValidation();
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'chatName' => ['nullable', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($this->editingId)],
            'role' => ['required', new Enum(Role::class)],
            'isActive' => ['boolean'],
            'sendInvite' => ['boolean'],
            'password' => [$this->editingId || $this->sendInvite ? 'nullable' : 'required', Password::min(10)->letters()->numbers()],
        ]);

        // The super admin always stays an active administrator, and only the super admin edits that account.
        $target = $this->editingId ? User::findOrFail($this->editingId) : null;
        if ($target?->is_super_admin) {
            if (! $this->user()->is_super_admin) {
                $this->addError('email', __('Only the super admin can change this account.'));

                return;
            }
            if ($this->role !== Role::Admin->value || ! $this->isActive) {
                $this->addError('role', __('The super admin always stays an active administrator.'));

                return;
            }
        }

        // Never lock yourself out.
        if ($this->editingId === $this->user()->id && ($this->role !== Role::Admin->value || ! $this->isActive)) {
            $this->addError('role', __('You cannot remove your own administrator access.'));

            return;
        }

        $user = $this->editingId ? User::findOrFail($this->editingId) : new User;
        $user->fill(['name' => $data['name'], 'chat_name' => trim(strip_tags((string) $data['chatName'])) ?: null, 'email' => mb_strtolower($data['email']), 'role' => $data['role'], 'is_active' => $data['isActive']]);
        if ($data['password']) {
            $user->password = $data['password'];
        } elseif (! $user->exists) {
            $user->password = Str::password(40); // unknown to anyone until the owner sets their own
        }
        $isNew = ! $user->exists;
        $user->save();
        $this->showForm = false;

        if ($isNew && $this->sendInvite && $user->is_active) {
            $this->deliverInvite($user, __('User saved.').' ');
        } else {
            $this->toast(__('User saved.'));
        }
    }

    /**
     * Deletes a user. Only the super admin may do it, and never on their own account. Their sign-ins end at
     * once; what they did stays (orders, leads, chats keep their data, the link to the user becomes empty).
     */
    public function delete(int $id): void
    {
        abort_unless($this->user()->is_super_admin, 403);
        $user = User::findOrFail($id);
        if ($user->is_super_admin || $user->id === $this->user()->id) {
            $this->toast(__('You cannot delete your own account.'), 'error');

            return;
        }
        DB::table('sessions')->where('user_id', $user->id)->delete();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        DB::table('password_invite_tokens')->where('email', $user->email)->delete();
        $user->delete();
        if ($this->editingId === $id) {
            $this->showForm = false;
            $this->editingId = null;
        }
        $this->toast(__('User deleted.'));
    }

    /** "Send a set-password link" on an existing user. */
    public function sendLink(int $id): void
    {
        $user = User::findOrFail($id);
        if ($user->is_super_admin && ! $this->user()->is_super_admin) {
            $this->toast(__('Only the super admin can change this account.'), 'error');

            return;
        }
        if (! $user->is_active) {
            $this->toast(__('Activate the account first: disabled accounts cannot sign in.'), 'error');

            return;
        }
        $this->deliverInvite($user);
    }

    private function deliverInvite(User $user, string $prefix = ''): void
    {
        try {
            $status = $user->sendInvite();
        } catch (\Throwable $e) {
            Log::error('Admin invite email failed', ['user' => $user->id, 'error' => $e->getMessage()]);
            $this->toast($prefix.__('The email could not be sent. Check the mail settings and try again.'), 'error');

            return;
        }
        $status === PasswordBroker::RESET_THROTTLED
            ? $this->toast(__('A link was sent less than a minute ago. Wait a moment and try again.'), 'error')
            : $this->toast($prefix.__('A link to set the password was sent to :email.', ['email' => $user->email]));
    }

    public function render()
    {
        return view('livewire.admin.users', ['users' => User::orderBy('name')->get(), 'roles' => Role::cases()]);
    }
}
