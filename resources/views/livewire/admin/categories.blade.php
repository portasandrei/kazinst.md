<div>
    <x-admin.header title="{{ __('Categories') }}" subtitle="{{ __('Catalogue structure, texts and SEO for each category.') }}">
        <x-slot:actions><button wire:click="create" class="btn-primary h-10"><x-icon name="plus" class="size-4" /> {{ __('New category') }}</button></x-slot:actions>
    </x-admin.header>

    <div class="grid gap-6 xl:grid-cols-[24rem_1fr]">
        <div class="adm-card max-h-[calc(100vh-11rem)] overflow-y-auto p-3 xl:sticky xl:top-8">
            @foreach ($tree[0] ?? [] as $c)
                @include('livewire.admin.partials.category-row', ['c' => $c, 'depth' => 0])
            @endforeach
        </div>

        <div>
            @if ($showForm)
                <div class="space-y-6">
                    <section class="adm-card space-y-5 p-5">
                        <div class="flex items-center justify-between">
                            <h2 class="font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">{{ $form->category ? __('Edit: :name', ['name' => $form->category->getTranslation('name', 'ro')]) : __('New category') }}</h2>
                            <x-admin.lang-switch />
                        </div>
                        <x-admin.tr-field label="{{ __('Name') }}" model="form.name" />
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div class="sm:col-span-2">
                                <label class="label" for="cp">{{ __('Parent category') }}</label>
                                <select id="cp" wire:model="form.parent_id" class="field">
                                    <option value="">{{ __('— (root)') }}</option>
                                    @foreach ($all as $c)
                                        @continue($form->category && $c->id === $form->category->id)
                                        <option value="{{ $c->id }}">{{ $c->parent_id ? '— ' : '' }}{{ $c->getTranslation('name', 'ro') }}</option>
                                    @endforeach
                                </select>
                                @error('form.parent_id')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
                            </div>
                            <div><label class="label" for="cs">{{ __('Order') }}</label><input id="cs" type="number" wire:model="form.sort" class="field"></div>
                        </div>
                        <div class="flex flex-wrap items-center gap-5">
                            <div class="size-20 overflow-hidden rounded-xl bg-ink-50 ring-1 ring-ink-200">
                                @if ($form->image)<img src="{{ media_url($form->image, 160) }}" alt="" class="size-full object-cover">@endif
                            </div>
                            <label class="btn-ghost btn-sm cursor-pointer">{{ __('Image') }}<input type="file" wire:model="upload" accept="image/*" class="sr-only"></label>
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_visible" class="size-4 rounded border-ink-300 text-ember-500"> {{ __('Visible on site') }}</label>
                        </div>
                        <x-admin.tr-field label="{{ __('Description (shown under the products — SEO text)') }}" model="form.description" type="rich" />
                    </section>
                    <x-admin.seo-panel :base-url="$form->category?->parent ? dirname($form->category->url('ro')).'/' : url('categorie').'/'"
                                       :fallback-title="$form->category?->metaTitle() ?? ''" :fallback-description="$form->category?->metaDescription() ?? ''" />
                    <div class="flex items-center justify-between">
                        @if ($form->category)
                            <button wire:click="delete" wire:confirm="{{ __('Delete the category?') }}" class="btn text-rust-600 hover:bg-rust-50"><x-icon name="trash" class="size-4" /> {{ __('Delete') }}</button>
                        @else <span></span> @endif
                        <button wire:click="save" class="btn-primary h-11 px-8">{{ __('Save') }}</button>
                    </div>
                </div>
            @else
                <div class="adm-card grid place-items-center p-16 text-center text-sm text-ink-500">{{ __('Select a category from the list to edit it.') }}</div>
            @endif
        </div>
    </div>
</div>
