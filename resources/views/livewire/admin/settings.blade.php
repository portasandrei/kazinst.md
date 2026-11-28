<div>
    <x-admin.header title="{{ __('Settings') }}" subtitle="{{ __('Contact details, delivery and the AI assistant.') }}" />
    <form wire:submit="save" class="grid max-w-5xl gap-6 lg:grid-cols-2">
        @foreach ([__('Shop & contacts') => array_filter($fields, fn ($k) => ! str_starts_with($k, 'chat_'), ARRAY_FILTER_USE_KEY), __('Chat assistant (OpenAI)') => array_filter($fields, fn ($k) => str_starts_with($k, 'chat_'), ARRAY_FILTER_USE_KEY)] as $group => $items)
            <section class="adm-card space-y-4 self-start p-5">
                <h2 class="font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">{{ $group }}</h2>
                @if ($loop->last)
                    <p @class(['rounded-lg px-3 py-2 text-sm', 'bg-moss-50 text-moss-700' => $aiConfigured, 'bg-amber-50 text-ink-800' => ! $aiConfigured])>
                        {{ $aiConfigured ? __('The OpenAI key is configured (default model: :model).', ['model' => $model]) : __('The OpenAI key is missing. Add OPENAI_API_KEY to .env — the key is never stored in the database.') }}
                    </p>
                @endif
                @foreach ($items as $key => [$label, $rules, $type])
                    <div wire:key="set-{{ $key }}">
                        @if ($type === 'toggle')
                            <label class="flex items-center gap-2.5 text-sm font-medium">
                                <input type="checkbox" x-data :checked="$wire.values['{{ $key }}'] === '1'" @change="$wire.set('values.{{ $key }}', $event.target.checked ? '1' : '0', false)" class="size-4 rounded border-ink-300 text-ember-500"> {{ __($label) }}
                            </label>
                        @elseif ($type === 'textarea')
                            <label class="label" for="s-{{ $key }}">{{ __($label) }}</label>
                            <textarea id="s-{{ $key }}" wire:model="values.{{ $key }}" rows="3" class="field"></textarea>
                        @elseif ($type === 'lines')
                            {{-- Editable list (one text per row), stored one per line. --}}
                            <div x-data="textList(@js($key), {{ \App\Livewire\Admin\Settings::MAX_SUGGESTIONS }})" wire:ignore.self>
                                <label class="label" for="s-{{ $key }}">{{ __($label) }}</label>
                                <ol class="space-y-1.5">
                                    <template x-for="(item, i) in list" :key="i">
                                        <li class="flex items-center gap-1.5">
                                            <span class="w-5 shrink-0 text-right text-xs tabular-nums text-ink-400" x-text="i + 1"></span>
                                            <input type="text" class="field py-2" maxlength="120" x-model="list[i]" @change="sync()" @blur="sync()" :aria-label="@js(__('Question')) + ' ' + (i + 1)">
                                            <button type="button" @click="move(i, -1)" :disabled="i === 0" class="grid size-9 shrink-0 place-items-center rounded-md text-ink-400 hover:bg-ink-100 hover:text-ink-900 disabled:opacity-30" aria-label="{{ __('Move up') }}"><x-icon name="chevron-down" class="size-4 rotate-180" /></button>
                                            <button type="button" @click="move(i, 1)" :disabled="i === list.length - 1" class="grid size-9 shrink-0 place-items-center rounded-md text-ink-400 hover:bg-ink-100 hover:text-ink-900 disabled:opacity-30" aria-label="{{ __('Move down') }}"><x-icon name="chevron-down" class="size-4" /></button>
                                            <button type="button" @click="remove(i)" class="grid size-9 shrink-0 place-items-center rounded-md text-ink-400 hover:bg-rust-50 hover:text-rust-600" aria-label="{{ __('Remove') }}"><x-icon name="trash" class="size-4" /></button>
                                        </li>
                                    </template>
                                </ol>
                                <div class="mt-2 flex gap-2" x-show="list.length < max">
                                    <input id="s-{{ $key }}" type="text" maxlength="120" x-model="draft" @keydown.enter.prevent="add()" class="field" placeholder="{{ __('New question…') }}" autocomplete="off">
                                    <button type="button" @click="add()" class="btn-ghost h-11 shrink-0"><x-icon name="plus" class="size-4" /> {{ __('Add') }}</button>
                                </div>
                                <p class="mt-1 text-xs text-ink-500">{{ __('Shown as quick buttons when the chat opens. Empty list = the built-in questions.') }}</p>
                            </div>
                        @elseif ($type === 'emails')
                            {{-- Recipient list: one address per row; stored comma-separated. --}}
                            <div x-data="emailList(@js($key), {{ \App\Livewire\Admin\Settings::MAX_RECIPIENTS }})" wire:ignore.self>
                                <label class="label" for="s-{{ $key }}">{{ __($label) }}</label>
                                <ul class="space-y-1.5" x-show="list.length" aria-live="polite">
                                    <template x-for="(email, i) in list" :key="email">
                                        <li class="flex items-center gap-2 rounded-lg bg-ink-50 py-1.5 pl-3 pr-1.5 text-sm ring-1 ring-ink-200">
                                            <x-icon name="mail" class="size-4 shrink-0 text-ink-400" />
                                            <span class="min-w-0 flex-1 truncate" x-text="email"></span>
                                            <button type="button" @click="remove(i)" class="grid size-8 place-items-center rounded-md text-ink-400 hover:bg-rust-50 hover:text-rust-600" :aria-label="@js(__('Remove')) + ' ' + email"><x-icon name="x" class="size-4" /></button>
                                        </li>
                                    </template>
                                </ul>
                                <div class="mt-2 flex gap-2" x-show="list.length < max">
                                    <input id="s-{{ $key }}" type="email" x-model="draft" @keydown.enter.prevent="add()" @keydown="error = ''" class="field" placeholder="{{ __('name@example.com') }}" autocomplete="off" :aria-invalid="error !== ''">
                                    <button type="button" @click="add()" class="btn-ghost h-11 shrink-0"><x-icon name="plus" class="size-4" /> {{ __('Add') }}</button>
                                </div>
                                <p class="mt-1 text-xs text-rust-600" x-show="error" x-text="error" role="alert"></p>
                                <p class="mt-1 text-xs text-ink-500" x-show="!list.length">{{ __('No recipients yet: the fallback address is used.') }}</p>
                                <p class="mt-1 text-xs text-ink-500" x-show="list.length >= max">{{ __('Maximum :count addresses.', ['count' => \App\Livewire\Admin\Settings::MAX_RECIPIENTS]) }}</p>
                            </div>
                        @else
                            <label class="label" for="s-{{ $key }}">{{ __($label) }}</label>
                            <input id="s-{{ $key }}" wire:model="values.{{ $key }}" class="field">
                        @endif
                        @error('values.'.$key)<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </section>
        @endforeach
        <div class="lg:col-span-2"><button class="btn-primary h-11 px-8">{{ __('Save settings') }}</button></div>
    </form>
</div>

@script
<script>
    // Editable list of short texts bound to a setting stored one per line.
    Alpine.data('textList', (key, max) => ({
        key, max, draft: '',
        list: [],
        init() { this.list = String($wire.values[key] || '').split(/\r?\n/).map((t) => t.trim()).filter(Boolean); },
        sync() { $wire.set('values.' + this.key, this.list.map((t) => t.trim()).filter(Boolean).join('\n'), false); },
        add() {
            const text = this.draft.trim();
            if (!text || this.list.length >= this.max) return;
            this.list.push(text);
            this.draft = '';
            this.sync();
        },
        move(i, dir) {
            const j = i + dir;
            if (j < 0 || j >= this.list.length) return;
            [this.list[i], this.list[j]] = [this.list[j], this.list[i]];
            this.sync();
        },
        remove(i) { this.list.splice(i, 1); this.sync(); },
    }));

    // Editable list of email addresses bound to a comma-separated setting.
    Alpine.data('emailList', (key, max) => ({
        key, max, draft: '', error: '',
        list: [],
        init() {
            this.list = String($wire.values[key] || '').split(/[,;\s]+/).map((e) => e.trim()).filter(Boolean);
        },
        sync() { $wire.set('values.' + this.key, this.list.join(', '), false); },
        add() {
            const email = this.draft.trim().toLowerCase();
            if (!email) return;
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { this.error = @js(__('Enter a valid email address.')); return; }
            if (this.list.includes(email)) { this.error = @js(__('This address is already in the list.')); return; }
            if (this.list.length >= this.max) return;
            this.list.push(email);
            this.draft = '';
            this.sync();
        },
        remove(i) { this.list.splice(i, 1); this.sync(); },
    }));
</script>
@endscript
