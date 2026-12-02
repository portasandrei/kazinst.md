<div x-data="{ del: null }" @keydown.escape.window="del = null">
    <x-admin.header title="{{ __('Users') }}" subtitle="{{ __('Who can access the panel and what they can do.') }}">
        <x-slot:actions><button wire:click="create" class="btn-primary h-10"><x-icon name="plus" class="size-4" /> {{ __('New user') }}</button></x-slot:actions>
    </x-admin.header>

    <div class="mb-6 grid gap-4 md:grid-cols-2 2xl:grid-cols-4">
        @foreach ($roles as $r)
            <div class="adm-card p-4"><p class="font-semibold">{{ $r->label() }}</p><p class="mt-1 text-sm text-ink-500">{{ $r->description() }}</p></div>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-[1fr_24rem]">
        <div class="adm-card overflow-hidden">
            <table class="w-full">
                <thead class="border-b border-ink-100 bg-ink-50/60"><tr><x-admin.th>{{ __('Name') }}</x-admin.th><x-admin.th>{{ __('Role') }}</x-admin.th><x-admin.th>{{ __('Status') }}</x-admin.th><th></th></tr></thead>
                <tbody class="divide-y divide-ink-100">
                    @foreach ($users as $u)
                        <tr wire:key="u-{{ $u->id }}">
                            <td class="adm-td"><p class="font-medium">{{ $u->name }}</p><p class="text-xs text-ink-500">{{ $u->email }}</p></td>
                            <td class="adm-td"><x-admin.badge :tone="$u->role === \App\Enums\Role::Admin ? 'ember' : 'ink'">{{ $u->role->label() }}</x-admin.badge>@if ($u->is_super_admin) <x-admin.badge tone="amber">{{ __('Super admin') }}</x-admin.badge>@endif</td>
                            <td class="adm-td"><x-admin.badge :tone="$u->is_active ? 'moss' : 'rust'">{{ $u->is_active ? __('Active') : __('Disabled') }}</x-admin.badge></td>
                            <td class="adm-td text-right"><div class="flex justify-end gap-1">
                                <button wire:click="edit({{ $u->id }})" class="btn-ghost btn-sm">{{ __('Edit') }}</button>
                                @if (auth()->user()->is_super_admin && ! $u->is_super_admin && $u->id !== auth()->id())
                                    <button type="button" @click="del = @js(['id' => $u->id, 'name' => $u->name, 'email' => $u->email])" class="grid size-8 place-items-center rounded-lg text-ink-400 hover:bg-rust-50 hover:text-rust-600" aria-label="{{ __('Delete user :name', ['name' => $u->name]) }}" title="{{ __('Delete') }}"><x-icon name="trash" class="size-4" /></button>
                                @endif
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($showForm)
            <form wire:submit="save" class="adm-card space-y-4 self-start p-5">
                <h2 class="font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">{{ $editingId ? __('Edit user') : __('New user') }}</h2>
                <div><label class="label" for="un">{{ __('Name') }}</label><input id="un" wire:model="name" class="field">@error('name')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="ucn">{{ __('Name in the chat (optional)') }}</label><input id="ucn" wire:model="chatName" maxlength="60" class="field" placeholder="{{ __('e.g. Ana, Kazinst consultant') }}">@error('chatName')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="ue">{{ __('Email') }}</label><input id="ue" type="email" wire:model="email" class="field" autocomplete="off">@error('email')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="ur">{{ __('Role') }}</label>
                    <select id="ur" wire:model="role" class="field">@foreach ($roles as $r)<option value="{{ $r->value }}">{{ $r->label() }}</option>@endforeach</select>
                    @error('role')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror</div>
                @unless ($editingId)
                    <label class="flex items-start gap-2 text-sm"><input type="checkbox" wire:model.live="sendInvite" class="mt-0.5 size-4 rounded border-ink-300 text-ember-500">
                        <span>{{ __('Email a link so the user sets their own password') }}<span class="block text-xs text-ink-500">{{ __('The link is valid for 3 days.') }}</span></span></label>
                @endunless
                @if ($editingId || ! $sendInvite)
                    <div><label class="label" for="up">{{ $editingId ? __('New password (optional)') : __('Password') }}</label><x-admin.password-input id="up" wire:model="password" autocomplete="new-password" />
                        <p class="mt-1 text-xs text-ink-500">{{ __('At least 10 characters, letters and digits.') }}</p>@error('password')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror</div>
                @endif
                @if ($editingId)
                    <div class="rounded-xl bg-ink-50 p-3">
                        <button type="button" wire:click="sendLink({{ $editingId }})" wire:loading.attr="disabled" wire:target="sendLink" class="btn-ghost btn-sm w-full"><x-icon name="mail" class="size-4" /> {{ __('Send a set-password link') }}</button>
                        <p class="mt-1.5 text-xs text-ink-500">{{ __('The user gets an email with a link to choose a new password (valid 3 days).') }}</p>
                    </div>
                @endif
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="isActive" class="size-4 rounded border-ink-300 text-ember-500"> {{ __('Active account') }}</label>
                <div class="flex justify-end gap-2"><button type="button" wire:click="$set('showForm', false)" class="btn-ghost">{{ __('Cancel') }}</button><button class="btn-primary">{{ __('Save') }}</button></div>
            </form>
        @endif
    </div>
    @if (auth()->user()->is_super_admin)
        {{-- Delete confirmation (super admin only) --}}
        <div x-show="del" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-ink-950/50 p-4" x-transition.opacity @click.self="del = null">
            <template x-if="del">
                <div role="alertdialog" aria-modal="true" aria-labelledby="del-user-title" aria-describedby="del-user-text"
                     class="w-full max-w-md rounded-2xl bg-white p-6 shadow-[var(--shadow-pop)]" x-init="$nextTick(() => $refs.cancelUserDelete.focus())">
                    <span class="grid size-11 place-items-center rounded-full bg-rust-50 text-rust-600"><x-icon name="trash" class="size-5" /></span>
                    <h2 id="del-user-title" class="mt-4 text-lg font-semibold text-ink-950">{{ __('Delete this user?') }}</h2>
                    <p id="del-user-text" class="mt-1 text-sm text-ink-600">
                        <span class="font-medium text-ink-900" x-text="del.name"></span> · <span x-text="del.email"></span><br>
                        {{ __('The account is removed permanently and signed out everywhere. Orders, leads and chats it handled are kept. This cannot be undone.') }}
                        <span class="mt-2 block text-xs text-ink-500">{{ __('To only block access, edit the user and untick "Active account".') }}</span>
                    </p>
                    <div class="mt-6 grid grid-cols-2 gap-2">
                        <button type="button" x-ref="cancelUserDelete" @click="del = null" class="btn-ghost h-11">{{ __('Cancel') }}</button>
                        <button type="button" @click="$wire.delete(del.id).then(() => del = null)" wire:loading.attr="disabled" wire:target="delete"
                                class="btn h-11 bg-rust-600 text-white hover:bg-rust-700">{{ __('Delete permanently') }}</button>
                    </div>
                </div>
            </template>
        </div>
    @endif
</div>
