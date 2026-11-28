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
