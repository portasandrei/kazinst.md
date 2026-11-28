<div>
    <x-admin.header title="Slider" subtitle="Bannerele din capul paginii principale. Recomandat: imagini de 1600×900 px sau mai mari, cu subiectul spre dreapta.">
        <x-slot:actions>
            <button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="size-4" /> Slide nou</button>
        </x-slot:actions>
    </x-admin.header>

    @if ($showForm)
        <form wire:submit="save" class="adm-card mb-6 grid gap-6 p-5 lg:grid-cols-[20rem_1fr]">
            <div>
                <div class="relative aspect-[16/9] overflow-hidden rounded-lg bg-ink-100 ring-1 ring-ink-200">
                    @if ($image)
                        <img src="{{ media_url($image, 480) }}" alt="" class="size-full object-cover">
                    @else
                        <div class="grid size-full place-items-center text-ink-400"><x-icon name="image" class="size-8" /></div>
                    @endif
                    <div wire:loading wire:target="upload" class="absolute inset-0 grid place-items-center bg-white/80 text-sm">Se încarcă…</div>
                </div>
                <label class="btn-ghost mt-3 w-full cursor-pointer"><x-icon name="image" class="size-4" /> {{ $image ? 'Schimbă imaginea' : 'Încarcă imagine' }}<input type="file" wire:model="upload" accept="image/jpeg,image/png,image/webp" class="sr-only"></label>
                @error('upload')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
                @error('image')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
            </div>
            <div class="grid content-start gap-4">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold text-ink-900">{{ $editingId ? 'Editează slide' : 'Slide nou' }}</p>
                    <x-admin.lang-switch />
                </div>
                <x-admin.tr-field label="Titlu (opțional)" model="title" :max="120" hint="Gol = doar imaginea, fără text peste ea." />
                <x-admin.tr-field label="Subtitlu" model="subtitle" type="textarea" :rows="2" :max="240" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-admin.tr-field label="Text buton" model="button_label" :max="40" />
                    <div>
                        <label class="label" for="slide-link">Link</label>
                        <input id="slide-link" wire:model="link" class="field font-mono text-xs" placeholder="/categorie/centrale">
                        @error('link')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <x-admin.tr-field label="Text alternativ imagine (SEO)" model="image_alt" :max="160" />
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="is_active" class="rounded border-ink-300 text-ember-600"> Activ pe site</label>
                <div class="flex gap-2">
                    <button class="btn-primary">Salvează</button>
                    <button type="button" wire:click="$set('showForm', false)" class="btn-ghost">Anulează</button>
                </div>
            </div>
        </form>
    @endif

    <div class="adm-card divide-y divide-ink-100">
        @forelse ($slides as $slide)
            <div wire:key="slide-{{ $slide->id }}" class="flex items-center gap-4 p-3">
                <div class="flex flex-col">
                    <button type="button" wire:click="move({{ $slide->id }}, -1)" @disabled($loop->first) class="grid size-7 place-items-center text-ink-400 hover:text-ink-900 disabled:opacity-30" aria-label="Mută sus"><x-icon name="chevron-down" class="size-4 rotate-180" /></button>
                    <button type="button" wire:click="move({{ $slide->id }}, 1)" @disabled($loop->last) class="grid size-7 place-items-center text-ink-400 hover:text-ink-900 disabled:opacity-30" aria-label="Mută jos"><x-icon name="chevron-down" class="size-4" /></button>
                </div>
                <img src="{{ media_url($slide->image, 320) }}" alt="" class="aspect-[16/9] w-36 shrink-0 rounded-md object-cover ring-1 ring-ink-200">
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium text-ink-900">{{ $slide->getTranslation('title', 'ro') ?: '— fără titlu —' }}</p>
                    <p class="truncate text-xs text-ink-500">RU: {{ $slide->getTranslation('title', 'ru', false) ?: '—' }}</p>
                    @if ($slide->link)<p class="truncate font-mono text-xs text-ink-400">{{ $slide->link }}</p>@endif
                </div>
                <button type="button" wire:click="toggle({{ $slide->id }})" @class(['chip', 'bg-moss-50 text-moss-700' => $slide->is_active, 'bg-ink-100 text-ink-500' => ! $slide->is_active])>{{ $slide->is_active ? 'Activ' : 'Ascuns' }}</button>
                <button type="button" wire:click="edit({{ $slide->id }})" class="btn-ghost btn-sm">Editează</button>
                <button type="button" wire:click="delete({{ $slide->id }})" wire:confirm="Ștergeți slide-ul?" class="text-ink-400 hover:text-rust-600" aria-label="Șterge"><x-icon name="trash" class="size-4" /></button>
            </div>
        @empty
            <p class="px-4 py-10 text-center text-sm text-ink-500">Niciun slide. Pagina principală afișează un banner simplu.</p>
        @endforelse
    </div>
</div>
