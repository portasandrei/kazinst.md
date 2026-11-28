<x-layouts.shop :title="$page?->metaTitle()" :description="$page?->metaDescription() ?: setting('site_tagline')" :canonical="localized_url('')">
    @php
        $icons = ['centrale' => 'flame', 'conditionere' => 'snow', 'boilere' => 'droplet', 'radiatoare' => 'layers', 'podele-calde' => 'home',
            'pompe-si-vase-de-expansiune' => 'droplet', 'arzatoare' => 'flame', 'termostate-si-stabilizatoare' => 'clock',
            'robineti-si-conexiuni' => 'wrench', 'tevi-si-fitinguri' => 'link', 'scule-piese-consumabile' => 'wrench', 'kit-de-evacuare' => 'layers'];
        $centrale = $roots->firstWhere('slug', 'centrale');
    @endphp

    {{-- Hero: one clear message, one primary action, the real phone number. --}}
    <section class="relative overflow-hidden bg-ink-950 text-white">
        <div class="pointer-events-none absolute -right-40 -top-40 size-[38rem] rounded-full bg-ember-500/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-48 left-1/3 size-[30rem] rounded-full bg-ember-700/20 blur-3xl"></div>
        <div class="container-x relative grid items-center gap-10 py-14 lg:grid-cols-[1.15fr_1fr] lg:py-20">
            <div class="animate-rise">
                <p class="mb-5 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-ember-200 ring-1 ring-white/10">
                    <x-icon name="shield" class="size-3.5" /> {{ __('shop.products_count', ['count' => number_format($productCount, 0, ',', ' ')]) }} · Chișinău
                </p>
                <h1 class="max-w-xl text-[2.2rem] font-bold leading-[1.08] sm:text-5xl">{{ __('shop.hero_title') }}</h1>
                <p class="mt-5 max-w-lg text-[1.05rem] leading-relaxed text-ink-300">{{ __('shop.hero_sub') }}</p>
                <div class="mt-8 flex flex-wrap items-center gap-3">
                    @if ($centrale)
                        <a href="{{ $centrale->url() }}" class="btn-primary h-12 px-6 text-[0.95rem]">{{ __('shop.hero_cta') }} <x-icon name="arrow-right" class="size-4" /></a>
                    @endif
                    <button type="button" x-data @click="$dispatch('open-lead', { type: 'consultation' })" class="btn h-12 px-6 text-[0.95rem] text-white ring-1 ring-inset ring-white/25 hover:bg-white/10">
                        {{ __('shop.request_call') }}
                    </button>
                </div>
            </div>
            <div class="relative hidden lg:block">
                <div class="grid grid-cols-2 gap-3">
                    @foreach ($featured->take(4) as $i => $p)
                        <a href="{{ $p->url() }}" @class(['group rounded-2xl bg-white p-4 text-ink-950 transition hover:-translate-y-1', 'translate-y-6' => $i % 2 === 1])>
                            <img src="{{ $p->imageUrl(320) }}" alt="{{ $p->name }}" width="320" height="320" class="aspect-square w-full object-contain mix-blend-multiply" @if ($i < 2) fetchpriority="high" @else loading="lazy" @endif>
                            <p class="mt-2 line-clamp-1 text-sm font-medium">{{ $p->name }}</p>
                            <p class="text-sm font-semibold text-ember-700 tabular-nums">{{ format_price($p->price) }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Trust strip --}}
    <section class="border-b border-ink-200/70 bg-white">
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
                        <span class="mt-8">
                            <span @class(['block font-semibold leading-snug', 'text-2xl font-display' => $i === 0])>{{ $c->name }}</span>
                            <span @class(['mt-1 block text-xs', 'text-ink-300' => $i === 0, 'text-ink-500' => $i !== 0])>{{ __('shop.products_count', ['count' => $c->product_count]) }}</span>
                        </span>
                        @if ($i === 0 && $c->children->isNotEmpty())
                            <span class="mt-5 hidden flex-wrap gap-2 sm:flex">
                                @foreach ($c->children->take(4) as $ch)
                                    <span class="chip bg-white/10 px-3 py-1 text-ink-200">{{ $ch->name }}</span>
                                @endforeach
                            </span>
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
                        <span class="mt-auto inline-flex items-center gap-1 pt-4 text-sm font-medium text-ember-700">{{ __('shop.view_all') }} <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-0.5" /></span>
                    </a>
                @endforeach
            </div>
        </section>

        @if ($page?->content && mb_strlen(strip_tags($page->content)) > 200)
            <section class="prose-kz mx-auto max-w-3xl py-10">{!! $page->content !!}</section>
        @endif
    </div>
</x-layouts.shop>
