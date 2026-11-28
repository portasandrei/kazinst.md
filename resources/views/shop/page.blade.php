<x-layouts.shop :title="$page->metaTitle()" :description="$page->metaDescription()" :canonical="$page->url()"
    :alternates="collect(config('shop.locales'))->mapWithKeys(fn ($l) => [$l => $page->url($l)])->all()"
    :noindex="$page->seo_noindex" :image="$page->image ? media_url($page->image, 1200) : null">
    <div class="container-x pt-6">
        <x-breadcrumbs :items="$page->isPost() ? [[__('shop.blog'), localized_url('blog')], [$page->title, null]] : [[$page->title, null]]" />
        <div @class(['mt-6 grid gap-10', 'lg:grid-cols-[1fr_22rem]' => $service])>
            <article>
                @if ($page->isPost() && ($date = $page->date()))
                    <time datetime="{{ $date->toDateString() }}" class="mb-2 block text-xs font-medium uppercase tracking-wide text-ink-500">{{ $date->locale(app()->getLocale())->isoFormat('D MMMM YYYY') }}</time>
                @endif
                <h1 class="text-[1.75rem] font-bold leading-tight text-ink-950 sm:text-4xl">{{ $page->title }}</h1>
                @if ($page->isPost() && $page->image)
                    <img src="{{ media_url($page->image, 1200) }}" alt="" width="1200" height="675" class="mt-6 aspect-[16/9] w-full max-w-3xl rounded-[var(--radius-card)] object-cover">
                @endif
                @if ($page->content)
                    <div class="prose-kz mt-6 max-w-3xl">{!! rich_html(page_tokens($page->content)) !!}</div>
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
        @if ($related->isNotEmpty())
            <section class="mt-14 border-t border-ink-100 pt-10" aria-labelledby="related-posts">
                <div class="flex items-end justify-between gap-4">
                    <h2 id="related-posts" class="text-2xl font-semibold text-ink-950">{{ __('shop.related_posts') }}</h2>
                    <a href="{{ localized_url('blog') }}" class="-my-2 inline-flex items-center gap-1.5 py-2.5 text-sm font-semibold text-ember-700">{{ __('shop.all_posts') }} <x-icon name="arrow-right" class="size-4" /></a>
                </div>
                <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($related as $post)
                        <x-post-card :post="$post" />
                    @endforeach
                </div>
            </section>
        @endif
        @if ($saleProducts)
            <h2 class="mt-12 text-2xl font-semibold text-ink-950">{{ __('shop.sale_title') }}</h2>
            <div class="mt-6"><livewire:shop.product-browser :sale-only="true" /></div>
        @endif
    </div>
    @if ($page->isPost())
        <script type="application/ld+json">{!! json_encode(array_filter([
            '@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $page->title,
            'datePublished' => $page->date()?->toIso8601String(), 'dateModified' => $page->updated_at?->toIso8601String(),
            'image' => $page->image ? media_url($page->image, 1200) : null, 'mainEntityOfPage' => $page->url(),
            'inLanguage' => app()->getLocale(), 'publisher' => ['@type' => 'Organization', 'name' => setting('site_name', 'Kazinst'), 'logo' => asset('images/brand/logo.png')],
        ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endif
</x-layouts.shop>
