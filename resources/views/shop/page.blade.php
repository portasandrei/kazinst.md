<x-layouts.shop :title="$page->metaTitle()" :description="$page->metaDescription()" :canonical="$page->url()"
    :alternates="collect(config('shop.locales'))->mapWithKeys(fn ($l) => [$l => $page->url($l)])->all()"
    :noindex="$page->seo_noindex" :image="$page->image ? media_url($page->image, 1200) : null">
    <div class="container-x pt-6">
        <x-breadcrumbs :items="[[$page->title, null]]" />
        <div @class(['mt-6 grid gap-10', 'lg:grid-cols-[1fr_22rem]' => $service])>
            <article>
                <h1 class="text-[1.75rem] font-bold leading-tight text-ink-950 sm:text-4xl">{{ $page->title }}</h1>
                @if ($page->content)
                    <div class="prose-kz mt-6 max-w-3xl">{!! $page->content !!}</div>
                @endif
            </article>
            @if ($service)
                <aside class="lg:sticky lg:top-32 lg:self-start">
                    <div class="rounded-3xl bg-ink-950 p-7 text-white">
                        <x-icon name="wrench" class="size-7 text-ember-400" />
                        <h2 class="mt-5 text-xl font-semibold">{{ __('shop.service_cta') }}</h2>
                        <p class="mt-2 text-sm text-ink-300">{{ __('shop.lead_sub') }}</p>
                        <button type="button" x-data @click="$dispatch('open-lead', { type: '{{ ['punere-in-functiune' => 'installation', 'reparatii' => 'repair'][$page->slug] ?? 'service' }}' })" class="btn-primary mt-6 h-11 w-full">{{ __('shop.request_call') }}</button>
                        <a href="{{ tel_href(setting('phone_service', setting('phone_main'))) }}" class="mt-3 flex items-center justify-center gap-2 text-sm font-semibold text-ember-200"><x-icon name="phone" class="size-4" /> {{ setting('phone_service', setting('phone_main')) }}</a>
                    </div>
                </aside>
            @endif
        </div>
        @if ($saleProducts)
            <h2 class="mt-12 text-2xl font-semibold text-ink-950">{{ __('shop.sale_title') }}</h2>
            <div class="mt-6"><livewire:shop.product-browser :sale-only="true" /></div>
        @endif
    </div>
</x-layouts.shop>
