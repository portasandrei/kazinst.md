<div>
    <x-admin.header title="{{ __('Menus') }}" subtitle="{{ __('Links shown in the site header and footer. Use internal paths (e.g. /contacte) or full URLs. The ⇥ button turns a link into a sub-item of the link above it.') }}" />
    <div class="adm-card max-w-3xl p-5">
        <div class="mb-5 flex items-center justify-between gap-3">
            <select wire:model.live="location" class="field w-60">@foreach ($locations as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
            <x-admin.lang-switch />
        </div>
        <div class="space-y-2">
            @foreach ($items as $i => $item)
                <div @class(['grid grid-cols-[auto_1fr_1fr_auto_auto] items-center gap-2', 'ml-8 border-l-2 border-ink-200 pl-3' => $item['child'] ?? false]) wire:key="mi-{{ $i }}-{{ $item['id'] }}">
                    <div class="flex flex-col">
                        <button wire:click="move({{ $i }}, -1)" class="text-ink-400 hover:text-ink-900" aria-label="{{ __('Up') }}"><x-icon name="chevron-down" class="size-4 rotate-180" /></button>
                        <button wire:click="move({{ $i }}, 1)" class="text-ink-400 hover:text-ink-900" aria-label="{{ __('Down') }}"><x-icon name="chevron-down" class="size-4" /></button>
                    </div>
                    <div>
                        @foreach (config('shop.locales') as $l)
                            <input x-show="$store.lang.current === '{{ $l }}'" wire:model="items.{{ $i }}.label.{{ $l }}" class="field py-2" placeholder="{{ __('Label (:lang)', ['lang' => $l]) }}">
                        @endforeach
                        @error("items.$i.label.ro")<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <input wire:model="items.{{ $i }}.url" class="field py-2 font-mono text-xs" placeholder="/contacte">
                        @error("items.$i.url")<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
                    </div>
                    <button wire:click="indent({{ $i }})" @disabled($i === 0) title="{{ ($item['child'] ?? false) ? __('Make top-level link') : __('Make sub-item') }}" aria-label="{{ ($item['child'] ?? false) ? __('Make top-level link') : __('Make sub-item') }}" @class(['grid size-10 place-items-center rounded-lg text-ink-400 hover:bg-ink-100 hover:text-ink-900 disabled:opacity-30', 'text-ember-700' => $item['child'] ?? false])><x-icon name="chevron-right" @class(['size-4', 'rotate-180' => $item['child'] ?? false]) /></button>
                    <button wire:click="remove({{ $i }})" class="grid size-10 place-items-center rounded-lg text-ink-400 hover:bg-rust-50 hover:text-rust-600"><x-icon name="trash" class="size-4" /></button>
                </div>
            @endforeach
        </div>
        <div class="mt-5 flex justify-between">
            <button wire:click="add" class="btn-ghost"><x-icon name="plus" class="size-4" /> {{ __('Add link') }}</button>
            <button wire:click="save" class="btn-primary px-8">{{ __('Save') }}</button>
        </div>
    </div>
</div>
