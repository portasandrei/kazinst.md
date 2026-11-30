@php
    $p = $product;
    $crumbs = $category ? $category->ancestors()->push($category)->map(fn ($c) => [$c->name, $c->url()])->all() : [];
    $crumbs[] = [$p->name, null];
    $gallery = collect([$p->image])->filter()->concat($p->images->pluck('path'))->unique()->values();
    $specs = $p->attributeValues->groupBy(fn ($v) => $v->attribute?->name)
        ->map(fn ($vals) => $vals->pluck('value')->implode(', '))
        ->merge($p->specs->mapWithKeys(fn ($s) => [$s->name => $s->value]));
    $faq = \App\Support\SeoContent::productFaq($p);
@endphp
<x-layouts.shop :title="$p->metaTitle()" :description="$p->metaDescription()" :canonical="$p->url()" og-type="product"
    :alternates="collect(config('shop.locales'))->mapWithKeys(fn ($l) => [$l => $p->url($l)])->all()"
    :noindex="$p->seo_noindex" :image="$p->image ? media_url($p->image, 1200) : null">
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode($p->jsonLd(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
        <script type="application/ld+json">{!! json_encode(\App\Support\SeoContent::faqJsonLd($faq), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
        @if ($p->image)<link rel="preload" as="image" href="{{ media_url($p->image, 800) }}" fetchpriority="high">@endif
    </x-slot:head>

    <div class="container-x pt-6">
        <x-breadcrumbs :items="$crumbs" />

        <div class="mt-6 grid gap-8 lg:grid-cols-[1.1fr_1fr] lg:gap-14">
            {{-- Gallery: swipe on touch screens (native scroll-snap), arrows + keyboard on desktop, thumbnails in sync. --}}
            <div class="lg:sticky lg:top-32 lg:self-start"
                 x-data="{
                     i: 0, n: {{ max(1, $gallery->count()) }},
                     go(k) { k = (k + this.n) % this.n; this.$refs.track.scrollTo({ left: k * this.$refs.track.clientWidth, behavior: 'smooth' }); this.i = k },
                     sync() { const t = this.$refs.track; this.i = Math.round(t.scrollLeft / Math.max(1, t.clientWidth)) },
                 }">
                <div class="group relative overflow-hidden rounded-3xl bg-white ring-1 ring-ink-200/70"
                     @if ($gallery->count() > 1) tabindex="0" role="region" aria-roledescription="carousel" aria-label="{{ $p->name }}"
                     @keydown.arrow-left.prevent="go(i - 1)" @keydown.arrow-right.prevent="go(i + 1)" @endif>
                    <div x-ref="track" @scroll.debounce.60ms="sync()" class="flex aspect-square snap-x snap-mandatory overflow-x-auto overscroll-x-contain scrollbar-none">
                        @forelse ($gallery as $idx => $g)
                            <div class="size-full shrink-0 snap-center snap-always" @if ($gallery->count() > 1) role="group" aria-roledescription="slide" aria-label="{{ $idx + 1 }} / {{ $gallery->count() }}" @endif>
                                <img src="{{ media_url($g, 800) }}" alt="{{ $idx === 0 ? ($p->image_alt ?: $p->name) : $p->name.' — '.($idx + 1) }}"
                                     width="800" height="800" @if ($idx === 0) fetchpriority="high" @else loading="lazy" decoding="async" @endif
                                     class="size-full select-none object-contain p-8 mix-blend-multiply" draggable="false">
                            </div>
                        @empty
                            <div class="size-full shrink-0">
                                <img src="{{ $p->imageUrl(800) }}" alt="{{ $p->image_alt ?: $p->name }}" width="800" height="800" class="size-full object-contain p-8 mix-blend-multiply">
                            </div>
                        @endforelse
                    </div>
                    @if ($pct = $p->discountPercent())
                        <span class="chip pointer-events-none absolute left-4 top-4 bg-ember-500 px-3 py-1 text-sm text-white">−{{ $pct }}%</span>
                    @endif
                    @if ($gallery->count() > 1)
                        {{-- Arrows: desktop only; on phones the gallery is swiped. --}}
                        <button type="button" @click="go(i - 1)" aria-label="{{ __('shop.slider_prev') }}"
                                class="absolute left-3 top-1/2 hidden size-11 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-ink-900 shadow-sm ring-1 ring-ink-200 transition hover:bg-white hover:ring-ember-400 md:grid">
                            <x-icon name="chevron-right" class="size-5 rotate-180" />
                        </button>
                        <button type="button" @click="go(i + 1)" aria-label="{{ __('shop.slider_next') }}"
                                class="absolute right-3 top-1/2 hidden size-11 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-ink-900 shadow-sm ring-1 ring-ink-200 transition hover:bg-white hover:ring-ember-400 md:grid">
                            <x-icon name="chevron-right" class="size-5" />
                        </button>
                        <span class="chip pointer-events-none absolute bottom-3 right-3 bg-ink-950/70 px-2.5 py-1 text-xs tabular-nums text-white" aria-live="polite"><span x-text="i + 1">1</span> / {{ $gallery->count() }}</span>
                        {{-- Dots: phones --}}
                        <div class="pointer-events-none absolute inset-x-0 bottom-3 flex justify-center gap-1.5 md:hidden" aria-hidden="true">
                            @foreach ($gallery as $idx => $g)
                                <span class="h-1.5 rounded-full transition-all" :class="i === {{ $idx }} ? 'w-5 bg-ember-500' : 'w-1.5 bg-ink-300'"></span>
                            @endforeach
                        </div>
                    @endif
                </div>
                @if ($gallery->count() > 1)
                    <div class="mt-3 flex gap-2 overflow-x-auto scrollbar-none">
                        @foreach ($gallery as $idx => $g)
                            <button type="button" @click="go({{ $idx }})" :class="i === {{ $idx }} ? 'ring-ember-500 ring-2' : 'ring-ink-200'" :aria-current="i === {{ $idx }}"
                                    class="size-16 shrink-0 overflow-hidden rounded-xl bg-white p-1.5 ring-1 transition sm:size-20" aria-label="{{ __('shop.slider_go', ['n' => $idx + 1]) }}">
                                <img src="{{ media_url($g, 160) }}" alt="" loading="lazy" width="80" height="80" class="size-full object-contain mix-blend-multiply">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Buy box --}}
            <div>
                <h1 class="text-[1.6rem] font-bold leading-tight text-ink-950 sm:text-[2rem]">{{ $p->name }}</h1>
                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-500">
                    @if ($p->sku)<span>{{ __('shop.sku') }}: <span class="font-medium text-ink-700 tabular-nums">{{ $p->sku }}</span></span>@endif
                    <span @class(['flex items-center gap-1.5 font-medium',
                        'text-moss-700' => $p->stock_status === 'instock',
                        'text-amber-600' => $p->stock_status === 'onbackorder',
                        'text-ink-500' => $p->stock_status === 'outofstock'])>
                        <span class="size-2 rounded-full bg-current"></span>{{ __('shop.'.$p->stock_status) }}
                        @if ($p->manage_stock && $p->stock_qty && $p->stock_qty < 10) · {{ $p->stock_qty }} buc. @endif
                    </span>
                </div>

                <div class="mt-6 rounded-3xl bg-white p-6 ring-1 ring-ink-200/70">
                    @if ($p->price)
                        <div class="flex items-baseline gap-3">
                            <span @class(['text-[2rem] font-bold tabular-nums leading-none', 'text-ember-700' => $p->isOnSale(), 'text-ink-950' => ! $p->isOnSale()])>{{ format_price($p->price) }}</span>
                            @if ($p->isOnSale())
                                <span class="text-lg text-ink-400 line-through tabular-nums">{{ format_price($p->regular_price) }}</span>
                            @endif
                        </div>
                        @if ($p->isOnSale() && $p->sale_ends_at)
                            <p class="mt-2 text-sm text-ember-700">{{ __('shop.sale') }} → {{ $p->sale_ends_at->translatedFormat('d F') }}</p>
                        @endif
                    @else
                        <span class="text-xl font-semibold text-ink-700">{{ __('shop.price_on_request') }}</span>
                    @endif

                    <div class="mt-6">
                        @if ($p->price && $p->inStock())
                            <livewire:shop.add-to-cart :product-id="$p->id" />
                        @endif
                        <button type="button" x-data @click="$dispatch('open-lead', { type: 'consultation', productId: {{ $p->id }}, message: @js($p->name) })"
                                class="btn-ghost mt-3 h-12 w-full">
                            <x-icon name="phone" class="size-4" /> {{ __('shop.request_call') }}
                        </button>
                    </div>

                    <ul class="mt-6 space-y-2.5 border-t border-ink-100 pt-5 text-sm text-ink-700">
                        <li class="flex items-center gap-2.5"><x-icon name="truck" class="size-4 text-ember-600" />{{ __('shop.free_delivery', ['sum' => format_price(setting('free_delivery_from', 3000))]) }}</li>
                        <li class="flex items-center gap-2.5"><x-icon name="wrench" class="size-4 text-ember-600" />{{ __('shop.lead_types.installation') }} · {{ __('shop.lead_types.service') }}</li>
                        <li class="flex items-center gap-2.5"><x-icon name="phone" class="size-4 text-ember-600" /><a href="{{ tel_href(setting('phone_main')) }}" class="font-semibold tabular-nums hover:text-ember-700">{{ setting('phone_main') }}</a></li>
                        <li><x-messengers class="gap-1.5" /></li>
                    </ul>
                </div>

                @if ($specs->isNotEmpty())
                    <section class="mt-8">
                        <h2 class="text-lg font-semibold text-ink-950">{{ __('shop.specs') }}</h2>
                        <dl class="mt-3 divide-y divide-ink-100 overflow-hidden rounded-2xl bg-white text-sm ring-1 ring-ink-200/70">
                            @foreach ($specs as $k => $v)
                                <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)] gap-4 px-4 py-2.5">
                                    <dt class="text-ink-500">{{ $k }}</dt><dd class="font-medium text-ink-900">{{ $v }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif

                @if ($p->short_description)
                    <div class="prose-kz mt-8">{!! rich_html($p->short_description) !!}</div>
                @endif
            </div>
        </div>

        @if ($p->description)
            <section class="mt-14 max-w-3xl">
                <h2 class="text-xl font-semibold text-ink-950">{{ __('shop.description') }}</h2>
                <div class="prose-kz mt-4">{!! rich_html($p->description) !!}</div>
            </section>
        @endif

        <x-faq :items="$faq" class="mt-14" />

        <x-product-rail :title="__('shop.upsells')" :products="$upsells" />
        <x-product-rail :title="__('shop.complementary')" :subtitle="__('shop.complementary_sub')" :products="$complementary" />
        <x-product-rail :title="__('shop.similar')" :products="$similar" :href="$category?->url()" />
    </div>
</x-layouts.shop>
