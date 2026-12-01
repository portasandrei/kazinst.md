@props(['title', 'subtitle' => null, 'products', 'href' => null])
@if ($products->isNotEmpty())
    <section {{ $attributes->merge(['class' => 'py-10']) }}>
        <div class="mb-5 flex items-end justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold text-ink-950 sm:text-2xl">{{ $title }}</h2>
                @if ($subtitle)<p class="mt-1 text-sm text-ink-600">{{ $subtitle }}</p>@endif
            </div>
            @if ($href)
                <a href="{{ $href }}" class="-my-2 inline-flex shrink-0 items-center gap-1 py-2.5 text-sm font-semibold text-ember-700 hover:text-ember-800">
                    {{ __('shop.view_all') }}<span class="sr-only">: {{ $title }}</span> <x-icon name="arrow-right" class="size-4" />
                </a>
            @endif
        </div>
        <div class="-mx-4 flex snap-x snap-mandatory gap-3 overflow-x-auto px-4 pb-2 scrollbar-none sm:mx-0 sm:grid sm:grid-cols-3 sm:overflow-visible sm:px-0 lg:grid-cols-4 xl:grid-cols-5">
            @foreach ($products as $p)
                <div class="w-[46vw] shrink-0 snap-start sm:w-auto"><x-product-card :product="$p" /></div>
            @endforeach
        </div>
    </section>
@endif
