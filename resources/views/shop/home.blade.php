<x-layouts.shop :title="$page?->metaTitle()" :description="$page?->metaDescription() ?: setting('site_tagline')" :canonical="localized_url('')">
    @php
        $icons = ['centrale' => 'flame', 'conditionere' => 'snow', 'boilere' => 'droplet', 'radiatoare' => 'layers', 'podele-calde' => 'home',
            'pompe-si-vase-de-expansiune' => 'droplet', 'arzatoare' => 'flame', 'termostate-si-stabilizatoare' => 'clock',
            'robineti-si-conexiuni' => 'wrench', 'tevi-si-fitinguri' => 'link', 'scule-piese-consumabile' => 'wrench', 'kit-de-evacuare' => 'layers'];
        $centrale = $roots->firstWhere('slug', 'centrale');
    @endphp

    @if ($slides->isNotEmpty())
        <x-slot:head>
            <link rel="preload" as="image" href="{{ media_url($slides->first()->image, 1200) }}" imagesrcset="{{ media_url($slides->first()->image, 480) }} 480w, {{ media_url($slides->first()->image, 800) }} 800w, {{ media_url($slides->first()->image, 1200) }} 1200w" imagesizes="(min-width: 1280px) 800px, (min-width: 1024px) 62vw, 100vw" fetchpriority="high">
        </x-slot:head>
    @endif

    {{-- Hero: managed slider (Admin → Slider) + one clear message, one primary action, the real phone number. --}}
    <section class="container-x pt-5 lg:pt-6">
        <div @class(['grid gap-4 lg:gap-5', 'lg:grid-cols-[1.65fr_1fr]' => $slides->isNotEmpty()])>
            @if ($slides->isNotEmpty())
                <x-hero-slider :slides="$slides" />
            @endif
            <div class="relative flex flex-col justify-center overflow-hidden rounded-[var(--radius-card)] bg-ink-950 p-7 text-white sm:p-9">
                <div class="pointer-events-none absolute -right-28 -top-28 size-80 rounded-full bg-ember-500/45 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-32 -left-16 size-72 rounded-full bg-ember-700/30 blur-3xl"></div>
                <div class="relative animate-rise">
                    <p class="mb-4 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-ember-200 ring-1 ring-white/10">
                        <x-icon name="shield" class="size-3.5" /> {{ __('shop.products_count', ['count' => number_format($productCount, 0, ',', ' ')]) }} · {{ __('shop.city_name') }}
                    </p>
                    <h1 class="text-[1.9rem] font-bold leading-[1.1] text-white sm:text-4xl">{{ __('shop.hero_title') }}</h1>
                    <p class="mt-4 text-[0.975rem] leading-relaxed text-ink-300">{{ __('shop.hero_sub') }}</p>
                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        @if ($centrale)
                            <a href="{{ $centrale->url() }}" class="btn-primary h-12 px-6 text-[0.95rem]">{{ __('shop.hero_cta') }} <x-icon name="arrow-right" class="size-4" /></a>
                        @endif
                        <a href="{{ tel_href(setting('phone_main')) }}" class="btn h-12 px-5 text-[0.95rem] text-white ring-1 ring-inset ring-white/25 hover:bg-white/10">
                            <x-icon name="phone" class="size-4" /> {{ setting('phone_main') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Trust strip --}}
    <section class="mt-5 border-y border-ink-200/70 bg-white">
        <div class="container-x grid grid-cols-2 gap-4 py-5 text-sm lg:grid-cols-4">
            @foreach ([['truck', __('shop.free_delivery', ['sum' => format_price(setting('free_delivery_from', 3000))])], ['wrench', __('shop.lead_types.installation')], ['shield', 'Garanție oficială'], ['phone', setting('phone_main')]] as [$ic, $txt])
                <div class="flex items-center gap-3 text-ink-700">
                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-ember-50 text-ember-600"><x-icon :name="$ic" class="size-[1.1rem]" /></span>
                    <span class="font-medium leading-tight">{{ $txt }}</span>
                </div>
            @endforeach
        </div>
    </section>

    <div class="container-x">
        {{-- Categories --}}
        <section class="py-12">
            <h2 class="mb-6 text-2xl font-semibold text-ink-950">{{ __('shop.catalog') }}</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($roots as $i => $c)
                    <a href="{{ $c->url() }}" @class(['group relative flex flex-col justify-between overflow-hidden rounded-2xl p-5 ring-1 transition hover:-translate-y-0.5 hover:shadow-[var(--shadow-lift)]',
                        'bg-ink-900 text-white ring-ink-900 sm:col-span-2 sm:row-span-2 sm:p-7' => $i === 0,
                        'bg-white ring-ink-200/70' => $i !== 0])>
                        <span @class(['grid size-10 place-items-center rounded-xl', 'bg-ember-500 text-white' => $i === 0, 'bg-ember-50 text-ember-600' => $i !== 0])>
                            <x-icon :name="$icons[$c->slug] ?? 'box'" class="size-5" />
                        </span>
                        <span @class(['mt-8', 'pr-20 sm:pr-24' => $i !== 0, 'sm:max-w-[55%]' => $i === 0])>
                            <span @class(['block font-semibold leading-snug', 'text-2xl font-display' => $i === 0])>{{ $c->name }}</span>
                            <span @class(['mt-1 block text-xs', 'text-ink-300' => $i === 0, 'text-ink-600' => $i !== 0])>{{ __('shop.products_count', ['count' => $c->product_count]) }}</span>
                        </span>
                        @if ($i === 0 && $c->children->isNotEmpty())
                            <span class="mt-5 hidden max-w-[55%] flex-wrap gap-2 sm:flex">
                                @foreach ($c->children->take(4) as $ch)
                                    <span class="chip bg-white/10 px-3 py-1 text-ink-200">{{ $ch->name }}</span>
                                @endforeach
                            </span>
                        @endif
                        @if ($thumb = $c->thumbnail())
                            <img src="{{ media_url($thumb, $i === 0 ? 480 : 160) }}" alt="" loading="lazy" decoding="async" width="160" height="160"
                                 @class(['pointer-events-none absolute object-contain transition duration-500 group-hover:scale-105',
                                     'right-5 top-5 size-28 rounded-2xl bg-white p-3 sm:right-7 sm:top-1/2 sm:size-48 sm:-translate-y-1/2 lg:size-56' => $i === 0, 'bottom-3 right-3 size-16 mix-blend-multiply sm:size-20' => $i !== 0])>
                        @endif
                        <x-icon name="arrow-right" class="absolute right-5 top-5 size-5 opacity-0 transition group-hover:opacity-60" />
                    </a>
                @endforeach
            </div>
        </section>

        <x-product-rail :title="__('shop.boilers')" :products="$boilers" :href="$centrale?->url()" />
        <x-product-rail :title="__('shop.on_sale')" :products="$sale" :href="localized_url('reduceri')" />
        <x-product-rail :title="__('shop.popular')" :products="$featured" />

        {{-- Services --}}
        <section class="my-10 grid overflow-hidden rounded-3xl bg-ember-50 ring-1 ring-ember-100 lg:grid-cols-[1fr_1.3fr]">
            <div class="p-8 sm:p-10">
                <h2 class="text-2xl font-semibold text-ink-950 sm:text-3xl">{{ __('shop.services') }}</h2>
                <p class="mt-3 max-w-md text-ink-700">{{ __('shop.lead_sub') }}</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <button type="button" x-data @click="$dispatch('open-lead', { type: 'service' })" class="btn-primary h-11">{{ __('shop.service_cta') }}</button>
                    <a href="{{ tel_href(setting('phone_service', setting('phone_main'))) }}" class="btn-ghost h-11"><x-icon name="phone" class="size-4" /> {{ setting('phone_service', setting('phone_main')) }}</a>
                </div>
            </div>
            <div class="grid gap-px bg-ember-100 sm:grid-cols-3">
                @foreach ([['punere-in-functiune', 'installation', 'flame'], ['deservire-tehnica', 'service', 'shield'], ['reparatii', 'repair', 'wrench']] as [$slug, $type, $ic])
                    <a href="{{ localized_url($slug) }}" class="group flex flex-col bg-ember-50 p-6 transition hover:bg-white">
                        <x-icon :name="$ic" class="size-6 text-ember-600" />
                        <span class="mt-6 font-semibold text-ink-950">{{ __('shop.lead_types.'.$type) }}</span>
                        <span class="mt-auto inline-flex items-center gap-1 pt-4 text-sm font-medium text-ember-700" aria-hidden="true">{{ __('shop.view_all') }} <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-0.5" /></span>
                    </a>
                @endforeach
            </div>
        </section>

        @if ($page?->content && mb_strlen(strip_tags($page->content)) > 200)
            <section class="prose-kz mx-auto max-w-3xl py-10">{!! rich_html($page->content) !!}</section>
        @endif
    </div>
</x-layouts.shop>
