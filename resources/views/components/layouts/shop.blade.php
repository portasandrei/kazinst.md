@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'image' => null,
    'noindex' => false,
    'alternates' => null,  // [locale => url]
    'ogType' => 'website',
])
@php
    $locale = app()->getLocale();
    $siteName = setting('site_name', 'Kazinst');
    $title = $title ?: $siteName.' — '.setting('site_tagline');
    $canonical = $canonical ?: url()->current();
    $alternates = $alternates ?: collect(config('shop.locales'))->mapWithKeys(fn ($l) => [$l => switch_locale_url($l)])->all();
    $roots = \App\Models\Category::roots();
    $menu = \App\Models\MenuItem::tree('main');
    $phone = setting('phone_main');
    $mobile = setting('phone_mobile');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" class="scroll-pt-24">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @if ($description)<meta name="description" content="{{ str($description)->squish()->limit(165) }}">@endif
    <meta name="robots" content="{{ $noindex || config('shop.noindex') ? 'noindex, follow' : 'index, follow, max-image-preview:large' }}">
    <link rel="canonical" href="{{ $canonical }}">
    @foreach ($alternates as $l => $href)
        <link rel="alternate" hreflang="{{ $l }}" href="{{ $href }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $alternates[config('shop.default_locale')] ?? $canonical }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $title }}">
    @if ($description)<meta property="og:description" content="{{ str($description)->squish()->limit(200) }}">@endif
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:locale" content="{{ $locale === 'ru' ? 'ru_MD' : 'ro_MD' }}">
    @if ($image)<meta property="og:image" content="{{ $image }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#900000">
    <link rel="icon" href="{{ asset('images/brand/icon-180.png') }}" type="image/png" sizes="180x180">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/icon-180.png') }}">
    {{ $head ?? '' }}
    {{-- Production: the stylesheet is inlined (no render-blocking request; fonts use absolute /build URLs). --}}
    @if (app()->isProduction() && is_file(public_path('build/manifest.json')))
        {{-- The main font files for this language, fetched before the CSS asks for them (no late font swap). --}}
        @foreach ($locale === 'ru' ? ['unbounded/files/unbounded-cyrillic', 'onest/files/onest-cyrillic'] : ['unbounded/files/unbounded-latin', 'onest/files/onest-latin'] as $font)
            <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ \Illuminate\Support\Facades\Vite::asset('node_modules/@fontsource-variable/'.$font.'-wght-normal.woff2') }}">
        @endforeach
        <style>{!! \Illuminate\Support\Facades\Vite::content('resources/css/app.css') !!}</style>
        @vite('resources/js/app.js')
    @else
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    @livewireStyles
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'HVACBusiness',
        'name' => $siteName,
        'url' => url('/'),
        'logo' => asset('images/brand/logo.png'),
        'telephone' => $phone,
        'email' => setting('email'),
        'image' => asset('images/brand/logo.png'),
        'description' => setting('site_tagline'),
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'str. Lunca Bâcului 26/1', 'addressLocality' => 'Chișinău', 'addressRegion' => 'Chișinău', 'addressCountry' => 'MD'],
        // Local SEO: the business serves Chișinău and the whole country.
        'areaServed' => [['@type' => 'City', 'name' => 'Chișinău'], ['@type' => 'Country', 'name' => 'Moldova']],
        'openingHours' => ['Mo-Fr 08:00-18:00', 'Sa 08:00-14:00'],
        'priceRange' => 'MDL',
        'currenciesAccepted' => 'MDL',
        'paymentAccepted' => 'Cash, Card',
        'sameAs' => array_values(array_filter([setting('facebook_url'), setting('instagram_url'), setting('tiktok_url'), setting('telegram_url')])),
        'contactPoint' => array_values(array_filter([
            ['@type' => 'ContactPoint', 'telephone' => $phone, 'contactType' => 'sales', 'areaServed' => 'MD', 'availableLanguage' => ['ro', 'ru']],
            setting('phone_service') ? ['@type' => 'ContactPoint', 'telephone' => setting('phone_service'), 'contactType' => 'technical support', 'areaServed' => 'MD', 'availableLanguage' => ['ro', 'ru']] : null,
        ])),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    <meta name="geo.region" content="MD-CU">
    <meta name="geo.placename" content="Chișinău">
</head>
<body class="min-h-screen">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Skip</a>

{{-- Top bar --}}
<div class="hidden bg-ember-600 text-[0.8125rem] text-white/85 md:block">
    <div class="container-x flex h-9 items-center justify-between gap-6">
        <div class="flex items-center gap-5">
            <span class="flex items-center gap-1.5"><x-icon name="pin" class="size-3.5 text-white" />{{ setting_localized('address') }}</span>
            <span class="hidden items-center gap-1.5 text-[0.6875rem] leading-tight xl:flex"><x-icon name="clock" class="size-3.5 shrink-0 text-white" /><span>{{ working_hours_html() }}</span></span>
        </div>
        <div class="flex items-center gap-5">
            @if ($free = setting('free_delivery_from'))
                <span class="flex items-center gap-1.5"><x-icon name="truck" class="size-3.5 text-white" />{{ __('shop.free_delivery', ['sum' => format_price($free)]) }}</span>
            @endif
            <div class="flex items-center gap-1 font-medium">
                @foreach (config('shop.locales') as $l)
                    <a href="{{ $alternates[$l] }}" hreflang="{{ $l }}" @class(['rounded px-1.5 py-0.5 uppercase', 'bg-white text-ember-600' => $l === $locale, 'hover:text-white' => $l !== $locale])>{{ $l }}</a>
                @endforeach
            </div>
        </div>
    </div>
</div>

{{-- Header --}}
<header x-data="{ menu: false, catalog: false, catLoaded: false, mobLoaded: false, active: {{ $roots->first()?->id ?? 'null' }} }" @keydown.escape.window="menu = false; catalog = false"
        :class="menu && '!z-[60]'" class="sticky top-0 z-40 border-b border-ink-200/70 bg-white/[0.97]">
    <div class="container-x flex h-[4.25rem] items-center gap-3 lg:gap-6">
        <button type="button" class="grid size-11 place-items-center rounded-full hover:bg-ink-100 lg:hidden" @pointerenter="mobLoaded = true" @touchstart.passive="mobLoaded = true" @focus="mobLoaded = true" @click="mobLoaded = true; $nextTick(() => menu = true)" aria-label="{{ __('shop.menu') }}">
            <x-icon name="menu" class="size-6" />
        </button>
        <a href="{{ localized_url('') }}" class="flex shrink-0 items-center" aria-label="{{ $siteName }}">
            <img src="{{ asset('images/brand/logo.webp') }}" alt="{{ $siteName }}" width="192" height="42" class="h-8 w-auto sm:h-9">
        </a>

        <button type="button" @pointerenter="catLoaded = true" @focus="catLoaded = true" @click="catLoaded = true; $nextTick(() => catalog = !catalog)" :aria-expanded="catalog" aria-controls="kz-catalog"
                class="btn-dark hidden h-11 px-4 lg:inline-flex">
            <x-icon name="menu" class="size-[1.1rem]" x-show="!catalog" /><x-icon name="x" class="size-[1.1rem]" x-show="catalog" x-cloak />
            {{ __('shop.catalog') }}
        </button>

        <div class="hidden flex-1 md:block"><livewire:shop.search-box /></div>

        <div class="ml-auto flex items-center gap-1 md:ml-0">
            <a href="{{ tel_href($phone) }}" class="hidden items-center gap-2.5 rounded-full py-1.5 pl-1.5 pr-3 hover:bg-ink-100 xl:flex">
                <span class="grid size-8 place-items-center rounded-full bg-ember-50 text-ember-600"><x-icon name="phone" class="size-4" /></span>
                <span class="leading-tight"><span class="block text-[0.7rem] text-ink-500">{{ __('shop.call_us') }}</span><span class="text-sm font-semibold tabular-nums">{{ $phone }}</span></span>
            </a>
            <x-messengers variant="plain" :labels="false" class="hidden gap-0 xl:flex" />
            <a href="{{ tel_href($phone) }}" class="grid size-11 place-items-center rounded-full hover:bg-ink-100 xl:hidden" aria-label="{{ __('shop.call_us') }}"><x-icon name="phone" class="size-[1.3rem]" /></a>
            <livewire:shop.cart-counter />
        </div>
    </div>

    {{-- Mobile search --}}
    <div class="container-x pb-3 md:hidden"><livewire:shop.search-box /></div>

    {{-- Secondary nav --}}
    <nav class="hidden border-t border-ink-100 lg:block" aria-label="Main">
        <div class="container-x flex h-11 items-center gap-1 whitespace-nowrap text-[0.875rem] font-medium text-ink-700">
            <a href="{{ localized_url('') }}" aria-label="{{ __('shop.home') }}" title="{{ __('shop.home') }}" @if (request()->routeIs('home', 'ru.home')) aria-current="page" @endif
               @class(['-ml-2 grid size-8 place-items-center rounded-full transition hover:bg-ink-100 hover:text-ember-700', 'bg-ink-100 text-ember-700' => request()->routeIs('home', 'ru.home')])><x-icon name="home" class="size-[1.1rem]" /></a>
            @foreach ($menu as $item)
                @if ($item->children->isEmpty())
                    <a href="{{ $item->href() }}" @if ($item->isActive()) aria-current="page" @endif
                       @class(['rounded-full px-3 py-1.5 transition hover:bg-ink-100 hover:text-ink-950', 'text-ember-700' => $item->url === '/reduceri', 'bg-ink-100 text-ink-950' => $item->isActive()])>{{ $item->label }}</a>
                @else
                    {{-- Dropdown: opens on hover and on click / keyboard; the label itself stays a link. --}}
                    <div class="relative" x-data="{ open: false }" @pointerenter="$event.pointerType === 'mouse' && (open = true)" @pointerleave="$event.pointerType === 'mouse' && (open = false)" @click.outside="open = false" @focusout="$el.contains($event.relatedTarget) || (open = false)" @keydown.escape.stop="open = false">
                        <div @class(['flex items-center rounded-full transition hover:bg-ink-100 hover:text-ink-950', 'bg-ink-100 text-ink-950' => $item->isActive()])>
                            <a href="{{ $item->href() }}" class="py-1.5 pl-3">{{ $item->label }}</a>
                            <button type="button" @click="open = $event.detail === 0 ? !open : true" :aria-expanded="open" aria-haspopup="true" class="grid h-8 w-7 place-items-center" aria-label="{{ $item->label }}: {{ __('shop.submenu') }}">
                                <x-icon name="chevron-down" class="size-3.5 transition" ::class="open && 'rotate-180'" />
                            </button>
                        </div>
                        <div x-show="open" x-cloak x-transition.opacity.duration.150ms class="absolute left-0 top-full z-50 pt-1.5">
                            <ul class="min-w-56 rounded-2xl bg-white p-1.5 shadow-[var(--shadow-pop)] ring-1 ring-ink-200/70">
                                @foreach ($item->children as $child)
                                    <li><a href="{{ $child->href() }}" @if ($child->isActive()) aria-current="page" @endif
                                           @class(['block rounded-xl px-3.5 py-2.5 text-ink-700 hover:bg-ink-50 hover:text-ember-700', 'text-ember-700' => $child->isActive()])>{{ $child->label }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif
            @endforeach
            <button type="button" x-data @click="$dispatch('open-lead', { type: 'service' })" class="ml-auto inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-ember-700 hover:bg-ember-50">
                <x-icon name="wrench" class="size-4" /> {{ __('shop.service_cta') }}
            </button>
        </div>
    </nav>

    {{-- Desktop mega catalog: main categories on the left; hovering (or focusing) one shows its subcategories as picture cards and its top brands. --}}
    @php($menuBrands = \App\Models\Category::menuBrands())
    <div x-show="catalog" x-cloak x-transition.opacity.duration.150ms @click.outside="catalog = false"
         class="absolute inset-x-0 top-full hidden pt-2 lg:block" id="kz-catalog">
        {{-- Rendered on first use only: keeps ~100 KB of hidden markup out of every page load. --}}
        <template x-if="catLoaded">
        <div class="container-x">
            <div class="grid h-[min(42rem,calc(100vh-9rem))] grid-cols-[19rem_1fr] overflow-hidden rounded-3xl bg-white shadow-[var(--shadow-pop)] ring-1 ring-ink-200/70">
                {{-- Main categories --}}
                <nav class="flex flex-col gap-1 overflow-y-auto border-r border-ink-100 p-2.5" aria-label="{{ __('shop.catalog') }}">
                    @foreach ($roots as $root)
                        <a href="{{ $root->url() }}" @mouseenter="active = {{ $root->id }}" @focus="active = {{ $root->id }}"
                           :class="active === {{ $root->id }} ? 'bg-ink-900 text-white' : 'bg-ink-50 text-ink-800 hover:bg-ink-100'"
                           class="group flex items-center gap-3 rounded-full py-1 pl-1 pr-3 text-[0.76rem] font-semibold uppercase tracking-wide transition">
                            <span class="grid size-8 shrink-0 place-items-center overflow-hidden rounded-full bg-white ring-1 ring-ink-200/70">
                                @if ($root->thumbnail())
                                    <img src="{{ media_url($root->thumbnail(), 160) }}" alt="" width="36" height="36" loading="lazy" decoding="async" class="size-full object-contain p-1">
                                @else
                                    <x-icon name="box" class="size-4 text-ink-400" />
                                @endif
                            </span>
                            <span class="min-w-0 flex-1 leading-tight">{{ $root->name }}</span>
                            <x-icon name="chevron-right" class="size-4 shrink-0 opacity-60" />
                        </a>
                    @endforeach
                    <a href="{{ localized_url('reduceri') }}" class="mt-1 flex items-center gap-3 rounded-full bg-ember-500 py-1 pl-1 pr-3 text-[0.76rem] font-semibold uppercase tracking-wide text-white transition hover:bg-ember-600"
                       @mouseenter="active = null" @focus="active = null">
                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-white/15 text-base font-bold">%</span>
                        <span class="flex-1">{{ __('shop.sale_title') }}</span>
                    </a>
                    <a href="{{ localized_url('categorii') }}" class="mt-auto flex items-center justify-between rounded-full px-3 py-2 text-sm font-semibold text-ember-700 hover:bg-ember-50">
                        {{ __('shop.all_categories') }} <x-icon name="arrow-right" class="size-4" />
                    </a>
                </nav>

                {{-- Subcategories of the active category --}}
                <div class="relative overflow-y-auto p-5">
                    @foreach ($roots as $root)
                        @php($children = $root->children->filter(fn ($c) => $c->product_count > 0)->values())
                        @php($brands = collect($menuBrands[$root->id] ?? [])->reject(fn ($b) => in_array(mb_strtolower($b['name']), ['altele', 'other', 'другие'], true)))
                        <section x-show="active === {{ $root->id }}" @if (! $loop->first) x-cloak @endif aria-label="{{ $root->name }}">
                            <div class="mb-4 flex items-baseline justify-between gap-4">
                                <p class="font-display text-lg font-semibold text-ink-950">{{ $root->name }}</p>
                                <a href="{{ $root->url() }}" class="inline-flex shrink-0 items-center gap-1 text-sm font-semibold text-ember-700 hover:text-ember-800">
                                    {{ __('shop.view_all') }}<span class="sr-only">: {{ $root->name }}</span> <span class="font-normal text-ink-400">({{ $root->product_count }})</span> <x-icon name="arrow-right" class="size-4" />
                                </a>
                            </div>
                            <div class="grid grid-cols-3 gap-3 xl:grid-cols-4">
                                @forelse ($children as $child)
                                    <a href="{{ $child->url() }}" class="group flex flex-col rounded-2xl bg-ink-50 p-3 ring-1 ring-transparent transition hover:bg-white hover:ring-ember-300 hover:shadow-sm">
                                        <span class="line-clamp-2 min-h-[2.2em] text-center text-[0.72rem] font-semibold uppercase leading-tight tracking-wide text-ink-700 group-hover:text-ember-700">{{ $child->name }}</span>
                                        <span class="mt-2 grid aspect-[4/3] place-items-center overflow-hidden">
                                            @if ($child->thumbnail())
                                                <img src="{{ media_url($child->thumbnail(), 320) }}" alt="" width="160" height="120" loading="lazy" decoding="async"
                                                     class="max-h-full w-auto object-contain mix-blend-multiply transition duration-300 group-hover:scale-105">
                                            @else
                                                <x-icon name="box" class="size-8 text-ink-300" />
                                            @endif
                                        </span>
                                        <span class="mt-1 text-center text-[0.7rem] text-ink-500">{{ __('shop.products_count', ['count' => $child->product_count]) }}</span>
                                    </a>
                                @empty
                                    <a href="{{ $root->url() }}" class="col-span-full rounded-2xl bg-ink-50 p-6 text-center text-sm font-semibold text-ember-700 hover:bg-ember-50">{{ __('shop.view_all') }} — {{ $root->name }}</a>
                                @endforelse
                            </div>
                            @if ($brands->isNotEmpty())
                                <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-ink-100 pt-4">
                                    <span class="mr-1 text-xs font-semibold uppercase tracking-wide text-ink-500">{{ __('shop.brands') }}</span>
                                    @foreach ($brands as $brand)
                                        <a href="{{ $root->url() }}?f[0]={{ $brand['id'] }}" class="chip bg-white px-3 py-1.5 text-ink-700 ring-1 ring-ink-200 hover:text-ember-700 hover:ring-ember-300">{{ $brand['name'] }}</a>
                                    @endforeach
                                </div>
                            @endif
                        </section>
                    @endforeach
                </div>
            </div>
        </div>
        </template>
    </div>

    {{-- Mobile drawer: rendered on first use only (touching or pointing at the menu button). --}}
    <template x-if="mobLoaded">
    <div x-show="menu" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-ink-950/50" @click="menu = false" x-show="menu" x-transition.opacity></div>
        <div class="absolute inset-y-0 left-0 flex w-[86%] max-w-sm flex-col bg-white" x-show="menu"
             x-transition:enter="transition duration-300 ease-[var(--ease-out-quart)]" x-transition:enter-start="-translate-x-full"
             x-transition:leave="transition duration-200" x-transition:leave-end="-translate-x-full">
            <div class="flex h-16 items-center justify-between border-b border-ink-100 px-4">
                <img src="{{ asset('images/brand/logo.webp') }}" alt="{{ $siteName }}" width="192" height="42" class="h-8 w-auto">
                <button type="button" @click="menu = false" class="grid size-10 place-items-center rounded-full hover:bg-ink-100" aria-label="{{ __('shop.close') }}"><x-icon name="x" /></button>
            </div>
            <div class="flex-1 overflow-y-auto px-2 py-3">
                <p class="px-3 pb-1 pt-2 text-xs font-semibold uppercase tracking-wide text-ink-500">{{ __('shop.catalog') }}</p>
                @foreach ($roots as $root)
                    <div x-data="{ o: false }">
                        <div class="flex items-center">
                            <a href="{{ $root->url() }}" class="flex flex-1 items-center gap-3 rounded-lg px-3 py-2 font-medium">
                                <span class="grid size-9 shrink-0 place-items-center overflow-hidden rounded-md bg-white ring-1 ring-ink-200/70">@if ($root->thumbnail())<img src="{{ media_url($root->thumbnail(), 160) }}" alt="" width="36" height="36" loading="lazy" class="size-full object-contain p-0.5">@endif</span>
                                {{ $root->name }}
                            </a>
                            @if ($root->children->isNotEmpty())
                                <button type="button" @click="o = !o" class="grid size-10 place-items-center text-ink-500" :aria-expanded="o"><x-icon name="chevron-down" class="size-4 transition" ::class="o && 'rotate-180'" /></button>
                            @endif
                        </div>
                        <div x-show="o" x-collapse class="mb-1 ml-3 border-l border-ink-200 pl-2">
                            @foreach ($root->children->filter(fn ($c) => $c->product_count > 0) as $child)
                                <a href="{{ $child->url() }}" class="block rounded-lg px-3 py-2 text-sm text-ink-600">{{ $child->name }}</a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                <a href="{{ localized_url('categorii') }}" class="mt-1 flex items-center gap-1.5 rounded-lg px-3 py-2.5 text-sm font-semibold text-ember-600">{{ __('shop.all_categories') }} <x-icon name="arrow-right" class="size-4" /></a>
                <p class="px-3 pb-1 pt-5 text-xs font-semibold uppercase tracking-wide text-ink-500">Kazinst</p>
                <a href="{{ localized_url('') }}" class="flex items-center gap-2 rounded-lg px-3 py-2.5 font-medium"><x-icon name="home" class="size-4 text-ink-500" /> {{ __('shop.home') }}</a>
                @foreach ($menu as $item)
                    <a href="{{ $item->href() }}" class="block rounded-lg px-3 py-2.5 font-medium">{{ $item->label }}</a>
                    @foreach ($item->children as $child)
                        <a href="{{ $child->href() }}" class="ml-3 block border-l border-ink-200 px-3 py-2 text-sm text-ink-600">{{ $child->label }}</a>
                    @endforeach
                @endforeach
            </div>
            <div class="border-t border-ink-100 p-4">
                <div class="mb-3 flex gap-2">
                    @foreach (config('shop.locales') as $l)
                        <a href="{{ $alternates[$l] }}" @class(['chip px-3 py-1 uppercase ring-1', 'bg-ink-900 text-white ring-ink-900' => $l === $locale, 'ring-ink-200' => $l !== $locale])>{{ $l }}</a>
                    @endforeach
                </div>
                <a href="{{ tel_href($phone) }}" class="btn-primary w-full"><x-icon name="phone" class="size-4" /> {{ $phone }}</a>
                <x-messengers class="mt-2 grid grid-cols-3 gap-2 [&>a]:gap-1 [&>a]:px-1 [&>a]:text-[0.8rem]" />
            </div>
        </div>
    </div>
    </template>
</header>

<main id="main">
    {{ $slot }}
</main>

{{-- Footer --}}
<footer class="mt-16 bg-ink-950 text-ink-300">
    <div class="container-x grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1.2fr]">
        <div>
            <a href="{{ localized_url('') }}" class="inline-flex rounded-lg bg-white px-3 py-2">
                <img src="{{ asset('images/brand/logo.webp') }}" alt="{{ $siteName }}" width="192" height="42" loading="lazy" class="h-8 w-auto">
            </a>
            <p class="mt-4 max-w-xs text-sm leading-relaxed">{{ __('shop.footer_about') }}</p>
            <div class="mt-5 flex gap-2">
                @foreach (social_links() as $label => [$url, $icon])
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="grid size-11 place-items-center rounded-full bg-white transition hover:scale-105" aria-label="{{ $label }}" title="{{ $label }}"><x-brand-icon :name="$icon" class="size-6" /></a>
                @endforeach
            </div>
        </div>
        <div>
            <p class="font-sans text-sm font-semibold tracking-normal text-white" style="font-family: var(--font-sans)">{{ __('shop.catalog') }}</p>
            <ul class="mt-3 text-sm sm:mt-4 sm:space-y-2">
                @foreach ($roots->take(8) as $root)
                    <li><a href="{{ $root->url() }}" class="block py-2 hover:text-white sm:inline sm:py-0">{{ $root->name }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <p class="text-sm font-semibold text-white" style="font-family: var(--font-sans); letter-spacing: 0">Kazinst</p>
            <ul class="mt-3 text-sm sm:mt-4 sm:space-y-2">
                @foreach (\App\Models\MenuItem::for('main')->whereNull('parent_id')->concat(\App\Models\MenuItem::for('footer'))->unique('url') as $item)
                    <li><a href="{{ $item->href() }}" class="block py-2 hover:text-white sm:inline sm:py-0">{{ $item->label }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <p class="text-sm font-semibold text-white" style="font-family: var(--font-sans); letter-spacing: 0">{{ __('shop.contacts') }}</p>
            <ul class="mt-3 space-y-1 text-sm sm:mt-4 sm:space-y-3">
                @foreach (array_filter([setting('phone_main'), setting('phone_mobile'), setting('phone_service')]) as $ph)
                    <li><a href="{{ tel_href($ph) }}" class="flex items-center gap-2 py-1.5 font-medium text-white tabular-nums hover:text-ember-300 sm:py-0"><x-icon name="phone" class="size-4 text-ember-400" />{{ $ph }}</a></li>
                @endforeach
                <li><x-messengers variant="dark" :labels="false" class="gap-1.5 py-1" /></li>
                <li><a href="mailto:{{ setting('email') }}" class="flex items-start gap-2 py-1.5 hover:text-white sm:py-0"><x-icon name="mail" class="mt-0.5 size-4 shrink-0 text-ember-400" />{{ setting('email') }}</a></li>
                <li class="flex items-start gap-2 py-1.5 sm:py-0"><x-icon name="pin" class="mt-0.5 size-4 shrink-0 text-ember-400" />{{ setting_localized('address') }}</li>
                <li class="flex items-start gap-2 py-1.5 sm:py-0"><x-icon name="clock" class="mt-0.5 size-4 shrink-0 text-ember-400" /><span>{{ working_hours_html() }}</span></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10">
        <div class="container-x flex flex-col gap-2 pb-24 pt-5 text-xs text-ink-400 sm:flex-row sm:justify-between sm:pb-5">
            <span>© {{ date('Y') }} {{ $siteName }}. {{ __('shop.city_name') }}, {{ __('shop.country') }}.</span>
            <a href="{{ localized_url('privacy-policy') }}" class="-my-2 py-2 hover:text-ink-300">{{ __('shop.privacy') }}</a>
        </div>
    </div>
</footer>

<livewire:shop.lead-form />
<livewire:shop.chat-widget />
@livewireScripts
</body>
</html>
