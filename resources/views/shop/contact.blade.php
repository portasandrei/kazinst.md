@php
    $phones = array_values(array_unique(array_filter([setting('phone_main'), setting('phone_mobile'), setting('phone_service')])));
    $address = setting_localized('address');
    $hours = working_hours_lines();
    // label => [url, icon, brand colour]
    $socials = array_filter([
        'Facebook' => [setting('facebook_url'), 'facebook', '#1877f2'],
        'Instagram' => [setting('instagram_url'), 'instagram', '#e1306c'],
        'Telegram' => [setting('telegram_url'), 'telegram', '#229ed9'],
    ], fn ($s) => filled($s[0]));
@endphp
<x-layouts.shop :title="$page->metaTitle()" :description="$page->metaDescription()" :canonical="$page->url()"
    :alternates="collect(config('shop.locales'))->mapWithKeys(fn ($l) => [$l => $page->url($l)])->all()" :noindex="$page->seo_noindex">
    <div class="container-x py-8">
        <x-breadcrumbs :items="[[$page->title, null]]" />
        <h1 class="mt-4 text-[1.75rem] font-bold leading-tight text-ink-950 sm:text-4xl">{{ $page->title }}</h1>
        <p class="mt-2 max-w-2xl text-sm text-ink-600">{{ $page->ownTranslation('excerpt') ?: __('shop.contact_intro') }}</p>

        <div class="mt-8 grid items-start gap-6 lg:grid-cols-[22rem_1fr]">
            <aside class="space-y-4" aria-label="{{ __('shop.contacts') }}">
                @if ($phones)
                    <div class="rounded-[var(--radius-card)] bg-ink-950 p-6 text-white">
                        <x-icon name="phone" class="size-6 text-ember-400" />
                        <h2 class="mt-4 text-sm font-semibold uppercase tracking-wide text-ink-300">{{ __('shop.phone') }}</h2>
                        <ul class="mt-2 space-y-1.5">
                            @foreach ($phones as $ph)
                                <li><a href="{{ tel_href($ph) }}" class="text-lg font-semibold tabular-nums hover:text-ember-300">{{ $ph }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div class="space-y-5 rounded-[var(--radius-card)] bg-white p-6 ring-1 ring-ink-200/70">
                    @if ($address)
                        <div class="flex gap-3">
                            <x-icon name="pin" class="mt-0.5 size-5 shrink-0 text-ember-600" />
                            <div>
                                <h2 class="text-sm font-semibold text-ink-950">{{ __('shop.contact_address') }}</h2>
                                <p class="mt-0.5 text-sm text-ink-600">{{ $address }}</p>
                                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($address) }}" target="_blank" rel="noopener" class="mt-1 inline-flex items-center gap-1 text-sm font-semibold text-ember-700">{{ __('shop.contact_map') }} <x-icon name="arrow-right" class="size-3.5" /></a>
                            </div>
                        </div>
                    @endif
                    @if ($hours)
                        <div class="flex gap-3">
                            <x-icon name="clock" class="mt-0.5 size-5 shrink-0 text-ember-600" />
                            <div>
                                <h2 class="text-sm font-semibold text-ink-950">{{ __('shop.contact_hours') }}</h2>
                                <p class="mt-0.5 text-sm text-ink-600">{{ working_hours_html() }}</p>
                            </div>
                        </div>
                    @endif
                    @if (setting('email'))
                        <div class="flex gap-3">
                            <x-icon name="mail" class="mt-0.5 size-5 shrink-0 text-ember-600" />
                            <div>
                                <h2 class="text-sm font-semibold text-ink-950">Email</h2>
                                <a href="mailto:{{ setting('email') }}" class="mt-0.5 block text-sm text-ink-600 hover:text-ember-700">{{ setting('email') }}</a>
                            </div>
                        </div>
                    @endif
                    @if ($socials)
                        <div class="border-t border-ink-100 pt-4">
                            <h2 class="text-sm font-semibold text-ink-950">{{ __('shop.contact_social') }}</h2>
                            <ul class="mt-3 flex flex-wrap gap-3">
                                @foreach ($socials as $label => [$url, $icon, $color])
                                    <li>
                                        <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ $label }}" title="{{ $label }}"
                                           class="grid size-12 place-items-center rounded-full text-white shadow-sm transition hover:scale-105 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2"
                                           style="background-color: {{ $color }}; outline-color: {{ $color }}"><x-icon :name="$icon" class="size-6" /></a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </aside>

            <livewire:shop.contact-form />
        </div>
    </div>
</x-layouts.shop>
