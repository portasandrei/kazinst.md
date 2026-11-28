@props([
    'model' => 'form',          // Livewire object holding seo_title / seo_description / slug / seo_noindex
    'baseUrl',                  // canonical URL without the slug, e.g. https://kazinst.md/produs/centrale/
    'fallbackTitle' => '',      // what Google shows when seo_title is empty
    'fallbackDescription' => '',
    'keyword' => false,
])
{{-- Yoast-style SEO box: Google snippet preview, length meters, slug, noindex, focus keyword. --}}
<section class="adm-card p-5" x-data="{
        title() { return ($wire.get('{{ $model }}.seo_title.' + $store.lang.current) || @js($fallbackTitle)) },
        desc() { return ($wire.get('{{ $model }}.seo_description.' + $store.lang.current) || @js($fallbackDescription)) },
        meter(len, lo, hi) { return len === 0 ? 'bg-ink-200' : (len < lo ? 'bg-amber-600' : (len <= hi ? 'bg-moss-600' : 'bg-rust-600')) },
    }">
    <div class="mb-4 flex items-center justify-between">
        <h2 class="flex items-center gap-2 font-semibold text-ink-950" style="font-family: var(--font-sans); letter-spacing: 0"><x-icon name="globe" class="size-4 text-ember-600" /> SEO</h2>
        <x-admin.lang-switch />
    </div>

    {{-- Snippet preview --}}
    <div class="rounded-xl bg-ink-50 p-4 ring-1 ring-ink-200/70">
        <p class="truncate text-xs text-ink-600">{{ rtrim($baseUrl, '/') }}/<span x-text="$wire.get('{{ $model }}.slug')"></span></p>
        <p class="mt-1 line-clamp-1 text-[1.05rem] leading-snug text-[#1a0dab]" x-text="title()"></p>
        <p class="mt-1 line-clamp-2 text-[0.8125rem] leading-relaxed text-ink-700" x-text="desc() || __('The description will be generated from the content.')"></p>
    </div>

    <div class="mt-4 space-y-4">
        <div>
            <x-admin.tr-field label="{{ __('SEO title (meta title)') }}" :model="$model.'.seo_title'" :max="60" live hint="Recomandat 30–60 caractere. Gol = generat automat." />
            <div class="mt-1.5 h-1 overflow-hidden rounded-full bg-ink-100"><div class="h-full transition-all" :class="meter(title().length, 30, 60)" :style="'width:' + Math.min(100, title().length / 60 * 100) + '%'"></div></div>
        </div>
        <div>
            <x-admin.tr-field label="{{ __('Meta description') }}" :model="$model.'.seo_description'" type="textarea" :rows="3" :max="160" live hint="Recomandat 120–160 caractere." />
            <div class="mt-1.5 h-1 overflow-hidden rounded-full bg-ink-100"><div class="h-full transition-all" :class="meter(desc().length, 120, 160)" :style="'width:' + Math.min(100, desc().length / 160 * 100) + '%'"></div></div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="seo-slug">{{ __('Slug (URL)') }}</label>
                <input id="seo-slug" wire:model.live.debounce.500ms="{{ $model }}.slug" class="field font-mono text-[0.8125rem]">
                @error($model.'.slug')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
            </div>
            @if ($keyword)
                <div>
                    <label class="label" for="seo-kw">{{ __('Focus keyword') }}</label>
                    <input id="seo-kw" wire:model="{{ $model }}.seo_keyword" class="field">
                </div>
            @endif
        </div>
        <label class="flex items-center gap-2.5 text-sm">
            <input type="checkbox" wire:model="{{ $model }}.seo_noindex" class="size-4 rounded border-ink-300 text-ember-500 focus:ring-ember-500">
            {{ __('Hide from Google (noindex)') }}
        </label>
    </div>
</section>
