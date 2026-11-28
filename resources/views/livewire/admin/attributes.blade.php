<div>
    <x-admin.header title="{{ __('Attributes') }}" subtitle="{{ __('Characteristics used for the catalogue filters (brand, power, volume…).') }}" />
    <div class="grid gap-6 lg:grid-cols-[20rem_1fr]">
        <div class="adm-card self-start p-2">
            @foreach ($attributeList as $a)
                <button wire:click="select({{ $a->id }})" wire:key="a-{{ $a->id }}" @class(['flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm',
                    'bg-ember-50 font-semibold text-ember-800' => $selectedId === $a->id, 'hover:bg-ink-50' => $selectedId !== $a->id])>
                    <span class="truncate">{{ $a->getTranslation('name', 'ro') }}</span><span class="text-xs text-ink-400">{{ $a->values_count }}</span>
                </button>
            @endforeach
            <button wire:click="$set('selectedId', null)" class="mt-2 flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-ember-700 hover:bg-ember-50"><x-icon name="plus" class="size-4" /> {{ __('New attribute') }}</button>
        </div>

        <div class="adm-card p-5">
            <div class="mb-4 flex items-center justify-between"><h2 class="font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">{{ $selectedId ? __('Edit attribute') : __('New attribute') }}</h2><x-admin.lang-switch /></div>
            <div class="grid gap-4 sm:grid-cols-[1fr_auto] sm:items-end">
                <x-admin.tr-field label="{{ __('Name') }}" model="attrName" />
                <label class="flex items-center gap-2 pb-2.5 text-sm"><input type="checkbox" wire:model="isFilterable" class="size-4 rounded border-ink-300 text-ember-500"> {{ __('Show as filter') }}</label>
            </div>

            @if ($selectedId)
                <h3 class="mb-2 mt-6 text-sm font-semibold">{{ __('Values') }}</h3>
                <div class="space-y-2">
                    @foreach ($values as $id => $v)
                        <div class="flex gap-2" wire:key="val-{{ $id }}">
                            @foreach (config('shop.locales') as $l)
                                <input x-show="$store.lang.current === '{{ $l }}'" wire:model="values.{{ $id }}.{{ $l }}" class="field py-2">
                            @endforeach
                            <button wire:click="deleteValue({{ $id }})" wire:confirm="{{ __('Delete the value? It will be removed from all products.') }}" class="grid size-10 shrink-0 place-items-center rounded-lg text-ink-400 hover:bg-rust-50 hover:text-rust-600"><x-icon name="trash" class="size-4" /></button>
                        </div>
                    @endforeach
                </div>
                <form wire:submit="addValue" class="mt-3 flex gap-2">
                    <input wire:model="newValue.ro" class="field py-2" placeholder="{{ __('New value (RO)') }}">
                    <input wire:model="newValue.ru" class="field py-2" placeholder="{{ __('RU (optional)') }}">
                    <button class="btn-ghost h-10 shrink-0">{{ __('Add') }}</button>
                </form>
                @error('newValue.ro')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
                <div class="mt-6 flex justify-end"><button wire:click="saveAttribute" class="btn-primary h-11 px-8">{{ __('Save') }}</button></div>
            @else
                <div class="mt-6 flex justify-end"><button wire:click="createAttribute" class="btn-primary h-11 px-8">{{ __('Create') }}</button></div>
            @endif
        </div>
    </div>
</div>
