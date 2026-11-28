@php
    $count = $roots->sum(fn ($r) => 1 + $r->children->count() + $r->children->sum(fn ($c) => $c->children->count()));
@endphp
<x-layouts.shop :title="__('shop.all_categories').' — '.setting('site_name', 'Kazinst')" :description="__('shop.all_categories_sub', ['count' => $count])" :canonical="localized_url('categorii')">
    <div class="container-x py-8">
        <x-breadcrumbs :items="[[__('shop.all_categories'), null]]" />
        <h1 class="mt-4 text-2xl font-semibold text-ink-950 sm:text-3xl">{{ __('shop.all_categories') }}</h1>
        <p class="mt-2 max-w-2xl text-sm text-ink-500">{{ __('shop.all_categories_sub', ['count' => $count]) }}</p>

        <div class="mt-8 grid items-start gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($roots as $root)
                <section class="flex gap-4 rounded-[var(--radius-card)] bg-white p-4 ring-1 ring-ink-200/70">
                    <a href="{{ $root->url() }}" class="size-20 shrink-0 overflow-hidden rounded-xl bg-ink-50">
                        @if ($root->thumbnail())
                            <img src="{{ media_url($root->thumbnail(), 160) }}" alt="" width="80" height="80" loading="lazy" class="size-full object-contain p-1.5 mix-blend-multiply">
                        @endif
                    </a>
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold text-ink-950"><a href="{{ $root->url() }}" class="hover:text-ember-600">{{ $root->name }}</a> <span class="text-xs font-normal text-ink-400">({{ $root->product_count }})</span></h2>
                        <ul class="mt-2 space-y-1.5 text-sm">
                            @foreach ($root->children->filter(fn ($c) => $c->product_count > 0) as $child)
                                <li>
                                    <a href="{{ $child->url() }}" class="text-ink-700 hover:text-ember-600">{{ $child->name }}</a> <span class="text-xs text-ink-400">{{ $child->product_count }}</span>
                                    @if ($child->children->isNotEmpty())
                                        <ul class="mt-1 flex flex-wrap gap-x-3 gap-y-1 pl-3 text-xs text-ink-500">
                                            @foreach ($child->children->filter(fn ($c) => $c->product_count > 0) as $grand)
                                                <li><a href="{{ $grand->url() }}" class="hover:text-ember-600">{{ $grand->name }}</a></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</x-layouts.shop>
