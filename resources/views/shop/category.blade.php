@php
    $crumbs = $category->ancestors()->map(fn ($c) => [$c->name, $c->url()])->push([$category->name, null])->all();
    $page = (int) request('page', 1);
    $filtered = request()->hasAny(['f', 'sort', 'min', 'max', 'stoc', 'q']);
    $seoText = $page === 1 && ! $filtered;
    $faq = $seoText ? \App\Support\SeoContent::categoryFaq($category) : [];
@endphp
<x-layouts.shop
    :title="$category->metaTitle().($page > 1 ? ' — '.$page : '')"
    :description="$category->metaDescription()"
    :canonical="$category->url().($page > 1 ? '?page='.$page : '')"
    :alternates="collect(config('shop.locales'))->mapWithKeys(fn ($l) => [$l => $category->url($l)])->all()"
    :noindex="$filtered"
    :image="$category->image ? media_url($category->image, 1200) : null">
    @if ($faq)
        <x-slot:head>
            <script type="application/ld+json">{!! json_encode(\App\Support\SeoContent::faqJsonLd($faq), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
        </x-slot:head>
    @endif

    <div class="container-x pt-6">
        <x-breadcrumbs :items="$crumbs" />
        <div class="mt-5 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <h1 class="text-[1.75rem] font-bold leading-tight text-ink-950 sm:text-4xl">{{ \App\Support\SeoContent::categoryPhrase($category) }}</h1>
        </div>

        @if ($children->isNotEmpty())
            <div class="scrollbar-none -mx-4 mt-5 flex gap-2 overflow-x-auto px-4 pb-1">
                @foreach ($children as $child)
                    <a href="{{ $child->url() }}" class="flex shrink-0 items-center gap-2 rounded-full bg-white py-1.5 pl-1.5 pr-4 text-sm font-medium ring-1 ring-ink-200 transition hover:ring-ink-400">
                        @if ($child->thumbnail())
                            <img src="{{ media_url($child->thumbnail(), 160) }}" alt="" class="size-7 rounded-full object-cover" loading="lazy" width="28" height="28">
                        @else
                            <span class="grid size-7 place-items-center rounded-full bg-ember-50 text-ember-600"><x-icon name="box" class="size-3.5" /></span>
                        @endif
                        {{ $child->name }}
                        <span class="text-xs text-ink-400 tabular-nums">{{ $child->product_count }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        <div class="mt-6">
            <livewire:shop.product-browser :category-id="$category->id" />
        </div>

        @if ($seoText)
            @if ($category->description)
                <section class="prose-kz mt-14 max-w-3xl border-t border-ink-200 pt-10">{!! rich_html($category->description) !!}</section>
            @elseif ($intro = \App\Support\SeoContent::categoryIntro($category))
                <section class="mt-14 max-w-3xl border-t border-ink-200 pt-10">
                    <p class="leading-relaxed text-ink-700">{{ $intro }}</p>
                </section>
            @endif
            <x-faq :items="$faq" class="mt-10" />
        @endif
    </div>
</x-layouts.shop>
