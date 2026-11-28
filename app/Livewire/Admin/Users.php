<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Title;

#[Title('Utilizatori')]
class Users extends AdminComponent
{
    protected string $ability = 'admin';

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $role = 'editor';

    public bool $isActive = true;

    public string $password = '';

    public bool $showForm = false;

    public function create(): void
    {
        $this->reset('editingId', 'name', 'email', 'password');
        $this->role = Role::Editor->value;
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
        $this->role = $u->role->value;
        $this->isActive = $u->is_active;
        $this->password = '';
        $this->showForm = true;
        $this->resetValidation();
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($this->editingId)],
            'role' => ['required', new Enum(Role::class)],
            'isActive' => ['boolean'],
            'password' => [$this->editingId ? 'nullable' : 'required', Password::min(10)->letters()->numbers()],
        ]);

        // Never lock yourself out.
        if ($this->editingId === $this->user()->id && ($this->role !== Role::Admin->value || ! $this->isActive)) {
            $this->addError('role', 'Nu vă puteți elimina propriul acces de administrator.');

            return;
        }

        $user = $this->editingId ? User::findOrFail($this->editingId) : new User;
        $user->fill(['name' => $data['name'], 'email' => mb_strtolower($data['email']), 'role' => $data['role'], 'is_active' => $data['isActive']]);
        if ($data['password']) {
            $user->password = $data['password'];
        }
        $user->save();
        $this->showForm = false;
        $this->toast('Utilizator salvat.');
    }

    public function render()
    {
        return view('livewire.admin.users', ['users' => User::orderBy('name')->get(), 'roles' => Role::cases()]);
    }
}
