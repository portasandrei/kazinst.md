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
    $menu = \App\Models\MenuItem::for('main');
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
    <meta name="robots" content="{{ $noindex ? 'noindex, follow' : 'index, follow, max-image-preview:large' }}">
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
    <meta property="og:locale" content="{{ $locale === 'ru' ? 'ru_RU' : 'ro_RO' }}">
    @if ($image)<meta property="og:image" content="{{ $image }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#1d2430">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'HVACBusiness',
        'name' => $siteName,
        'url' => url('/'),
        'logo' => asset('favicon.svg'),
        'telephone' => $phone,
        'email' => setting('email'),
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'str. Lunca Bâcului 26/1', 'addressLocality' => 'Chișinău', 'addressCountry' => 'MD'],
        'openingHours' => ['Mo-Fr 08:00-18:00', 'Sa 08:00-14:00'],
        'priceRange' => 'MDL',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    {{ $head ?? '' }}
</head>
<body class="min-h-screen">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Skip</a>

{{-- Top bar --}}
<div class="hidden bg-ink-950 text-[0.8125rem] text-ink-300 md:block">
    <div class="container-x flex h-9 items-center justify-between gap-6">
        <div class="flex items-center gap-5">
            <span class="flex items-center gap-1.5"><x-icon name="pin" class="size-3.5 text-ember-400" />{{ setting('address') }}</span>
            <span class="hidden items-center gap-1.5 xl:flex"><x-icon name="clock" class="size-3.5 text-ember-400" />{{ setting('working_hours') }}</span>
        </div>
        <div class="flex items-center gap-5">
            @if ($free = setting('free_delivery_from'))
                <span class="flex items-center gap-1.5"><x-icon name="truck" class="size-3.5 text-ember-400" />{{ __('shop.free_delivery', ['sum' => format_price($free)]) }}</span>
            @endif
            <div class="flex items-center gap-1 font-medium">
                @foreach (config('shop.locales') as $l)
                    <a href="{{ $alternates[$l] }}" hreflang="{{ $l }}" @class(['rounded px-1.5 py-0.5 uppercase', 'bg-white/10 text-white' => $l === $locale, 'hover:text-white' => $l !== $locale])>{{ $l }}</a>
                @endforeach
            </div>
        </div>
    </div>
</div>

{{-- Header --}}
<header x-data="{ menu: false, catalog: false }" @keydown.escape.window="menu = false; catalog = false"
        class="sticky top-0 z-40 border-b border-ink-200/70 bg-white/90 backdrop-blur-md supports-[backdrop-filter]:bg-white/80">
    <div class="container-x flex h-[4.25rem] items-center gap-3 lg:gap-6">
        <button type="button" class="grid size-11 place-items-center rounded-full hover:bg-ink-100 lg:hidden" @click="menu = true" aria-label="Menu">
            <x-icon name="menu" class="size-6" />
        </button>
        <a href="{{ localized_url('') }}" class="flex shrink-0 items-center gap-2" aria-label="{{ $siteName }}">
            <span class="grid size-9 place-items-center rounded-xl bg-ember-500 text-white"><x-icon name="flame" class="size-5" /></span>
            <span class="font-display text-[1.15rem] font-bold tracking-tight text-ink-950">KAZINST</span>
        </a>

        <button type="button" @click="catalog = !catalog" :aria-expanded="catalog"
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
            <a href="{{ tel_href($phone) }}" class="grid size-11 place-items-center rounded-full hover:bg-ink-100 xl:hidden" aria-label="{{ __('shop.call_us') }}"><x-icon name="phone" class="size-[1.3rem]" /></a>
            <livewire:shop.cart-counter />
        </div>
    </div>

    {{-- Mobile search --}}
    <div class="container-x pb-3 md:hidden"><livewire:shop.search-box /></div>

    {{-- Secondary nav --}}
    <nav class="hidden border-t border-ink-100 lg:block" aria-label="Main">
        <div class="container-x flex h-11 items-center gap-1 whitespace-nowrap text-[0.875rem] font-medium text-ink-700">
            @foreach ($menu as $item)
                <a href="{{ $item->href() }}" @class(['rounded-full px-3 py-1.5 transition hover:bg-ink-100 hover:text-ink-950', 'text-ember-700' => $item->url === '/reduceri'])>{{ $item->label }}</a>
            @endforeach
            <button type="button" x-data @click="$dispatch('open-lead', { type: 'service' })" class="ml-auto inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-ember-700 hover:bg-ember-50">
                <x-icon name="wrench" class="size-4" /> {{ __('shop.service_cta') }}
            </button>
        </div>
    </nav>

    {{-- Desktop mega catalog --}}
    <div x-show="catalog" x-cloak x-transition.opacity.duration.150ms @click.outside="catalog = false"
         class="absolute inset-x-0 top-full hidden border-b border-ink-200 bg-white shadow-[var(--shadow-pop)] lg:block">
        <div class="container-x grid max-h-[70vh] grid-cols-4 gap-x-8 gap-y-6 overflow-y-auto py-8 xl:grid-cols-5">
            @foreach ($roots as $root)
                <div>
                    <a href="{{ $root->url() }}" class="font-semibold text-ink-950 hover:text-ember-700">{{ $root->name }}</a>
                    <ul class="mt-2 space-y-1 text-sm text-ink-600">
                        @foreach ($root->children->filter(fn ($c) => $c->product_count > 0)->take(7) as $child)
                            <li><a href="{{ $child->url() }}" class="hover:text-ink-950">{{ $child->name }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Mobile drawer --}}
    <div x-show="menu" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-ink-950/50" @click="menu = false" x-show="menu" x-transition.opacity></div>
        <div class="absolute inset-y-0 left-0 flex w-[86%] max-w-sm flex-col bg-white" x-show="menu"
             x-transition:enter="transition duration-300 ease-[var(--ease-out-quart)]" x-transition:enter-start="-translate-x-full"
             x-transition:leave="transition duration-200" x-transition:leave-end="-translate-x-full">
            <div class="flex h-16 items-center justify-between border-b border-ink-100 px-4">
                <span class="font-display font-bold">KAZINST</span>
                <button type="button" @click="menu = false" class="grid size-10 place-items-center rounded-full hover:bg-ink-100" aria-label="Close"><x-icon name="x" /></button>
            </div>
            <div class="flex-1 overflow-y-auto px-2 py-3">
                <p class="px-3 pb-1 pt-2 text-xs font-semibold uppercase tracking-wide text-ink-500">{{ __('shop.catalog') }}</p>
                @foreach ($roots as $root)
                    <div x-data="{ o: false }">
                        <div class="flex items-center">
                            <a href="{{ $root->url() }}" class="flex-1 rounded-lg px-3 py-2.5 font-medium">{{ $root->name }}</a>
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
                <p class="px-3 pb-1 pt-5 text-xs font-semibold uppercase tracking-wide text-ink-500">Kazinst</p>
                @foreach ($menu as $item)
                    <a href="{{ $item->href() }}" class="block rounded-lg px-3 py-2.5 font-medium">{{ $item->label }}</a>
                @endforeach
            </div>
            <div class="border-t border-ink-100 p-4">
                <div class="mb-3 flex gap-2">
                    @foreach (config('shop.locales') as $l)
                        <a href="{{ $alternates[$l] }}" @class(['chip px-3 py-1 uppercase ring-1', 'bg-ink-900 text-white ring-ink-900' => $l === $locale, 'ring-ink-200' => $l !== $locale])>{{ $l }}</a>
                    @endforeach
                </div>
                <a href="{{ tel_href($phone) }}" class="btn-primary w-full"><x-icon name="phone" class="size-4" /> {{ $phone }}</a>
            </div>
        </div>
    </div>
</header>

<main id="main">
    {{ $slot }}
</main>

{{-- Footer --}}
<footer class="mt-16 bg-ink-950 text-ink-300">
    <div class="container-x grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1.2fr]">
        <div>
            <a href="{{ localized_url('') }}" class="flex items-center gap-2 text-white">
                <span class="grid size-9 place-items-center rounded-xl bg-ember-500"><x-icon name="flame" class="size-5" /></span>
                <span class="font-display text-lg font-bold">KAZINST</span>
            </a>
            <p class="mt-4 max-w-xs text-sm leading-relaxed">{{ setting('site_tagline') }}</p>
        </div>
        <div>
            <h2 class="font-sans text-sm font-semibold tracking-normal text-white" style="font-family: var(--font-sans)">{{ __('shop.catalog') }}</h2>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach ($roots->take(8) as $root)
                    <li><a href="{{ $root->url() }}" class="hover:text-white">{{ $root->name }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <h2 class="text-sm font-semibold text-white" style="font-family: var(--font-sans); letter-spacing: 0">Kazinst</h2>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach ($menu->concat(\App\Models\MenuItem::for('footer'))->unique('url') as $item)
                    <li><a href="{{ $item->href() }}" class="hover:text-white">{{ $item->label }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <h2 class="text-sm font-semibold text-white" style="font-family: var(--font-sans); letter-spacing: 0">{{ __('shop.contacts') }}</h2>
            <ul class="mt-4 space-y-3 text-sm">
                @foreach (array_filter([setting('phone_main'), setting('phone_mobile'), setting('phone_service')]) as $ph)
                    <li><a href="{{ tel_href($ph) }}" class="flex items-center gap-2 font-medium text-white tabular-nums hover:text-ember-300"><x-icon name="phone" class="size-4 text-ember-400" />{{ $ph }}</a></li>
                @endforeach
                <li class="flex items-start gap-2"><x-icon name="mail" class="mt-0.5 size-4 shrink-0 text-ember-400" /><a href="mailto:{{ setting('email') }}" class="hover:text-white">{{ setting('email') }}</a></li>
                <li class="flex items-start gap-2"><x-icon name="pin" class="mt-0.5 size-4 shrink-0 text-ember-400" />{{ setting('address') }}</li>
                <li class="flex items-start gap-2"><x-icon name="clock" class="mt-0.5 size-4 shrink-0 text-ember-400" />{{ setting('working_hours') }}</li>
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10">
        <div class="container-x flex flex-col gap-2 py-5 text-xs text-ink-500 sm:flex-row sm:justify-between">
            <span>© {{ date('Y') }} {{ $siteName }}. Chișinău, Moldova.</span>
            <a href="{{ localized_url('privacy-policy') }}" class="hover:text-ink-300">Privacy</a>
        </div>
    </div>
</footer>

<livewire:shop.lead-form />
<livewire:shop.chat-widget />
@livewireScripts
</body>
</html>
