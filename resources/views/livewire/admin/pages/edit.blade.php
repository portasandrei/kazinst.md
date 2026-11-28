@php($pg = $form->page)
<div>
    <x-admin.header :title="$pg ? $pg->getTranslation('title', 'ro') : 'Pagină nouă'" :back="route('admin.pages')"
                    :subtitle="$pg ? 'Actualizat '.$pg->updated_at?->diffForHumans().($pg->editor ? ' de '.$pg->editor->name : '') : null">
        <x-slot:actions>
            @if ($pg)<a href="{{ $pg->url('ro') }}" target="_blank" rel="noopener" class="btn-ghost h-10"><x-icon name="eye" class="size-4" /> Vezi</a>@endif
            <button wire:click="save" wire:loading.attr="disabled" class="btn-primary h-10 px-6">Salvează</button>
        </x-slot:actions>
    </x-admin.header>

    <div class="grid gap-6 xl:grid-cols-[1fr_20rem]">
        <div class="min-w-0 space-y-6">
            <section class="adm-card space-y-5 p-5">
                <div class="flex justify-end"><x-admin.lang-switch /></div>
                <x-admin.tr-field label="Titlu" model="form.title" />
                <x-admin.tr-field label="Rezumat (opțional)" model="form.excerpt" type="textarea" :rows="2" />
                <x-admin.tr-field label="Conținut" model="form.content" type="rich" />
            </section>
            <x-admin.seo-panel :base-url="url('/').'/'" :fallback-title="$pg?->metaTitle() ?? ''" :fallback-description="$pg?->metaDescription() ?? ''" />
        </div>
        <aside class="space-y-4 xl:sticky xl:top-8 xl:self-start">
            <div class="adm-card p-5">
                <h2 class="mb-4 font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">Publicare</h2>
                @if (! $pg?->is_home)
                    <label class="label" for="ps">Status</label>
                    <select id="ps" wire:model="form.status" class="field"><option value="published">Publicată</option><option value="draft">Ciornă</option></select>
                    <label class="label mt-4" for="pt">Tip</label>
                    <select id="pt" wire:model.live="form.type" class="field">@foreach (\App\Models\Page::TYPES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                    @if ($form->type === \App\Models\Page::TYPE_POST)
                        <label class="label mt-4" for="pd">Data publicării</label>
                        <input id="pd" type="date" wire:model="form.published_at" class="field">
                        @error('form.published_at')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
                        <p class="mt-1.5 text-xs text-ink-500">Articolele apar pe pagina <a href="{{ localized_url('blog') }}" target="_blank" class="text-ember-700 underline">/blog</a>, cele mai noi primele. Imaginea de mai jos devine coperta articolului.</p>
                    @endif
                @else
                    <p class="text-sm text-ink-500">Pagina principală: conținutul apare sub secțiunile homepage-ului.</p>
                @endif
                <p class="label mt-5">Imagine de partajare (Open Graph)</p>
                <div class="flex items-center gap-3">
                    <div class="h-16 w-28 overflow-hidden rounded-lg bg-ink-50 ring-1 ring-ink-200">@if ($form->image)<img src="{{ media_url($form->image, 320) }}" alt="" class="size-full object-cover">@endif</div>
                    <label class="btn-ghost btn-sm cursor-pointer">Alege<input type="file" wire:model="upload" accept="image/*" class="sr-only"></label>
                </div>
                @error('upload')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
                <button wire:click="save" class="btn-primary mt-5 w-full">Salvează</button>
            </div>
        </aside>
    </div>
</div>
