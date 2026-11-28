@php
    $paged = $posts->currentPage() > 1 ? ' — '.$posts->currentPage() : '';
@endphp
<x-layouts.shop :title="__('shop.blog').$paged.' — '.setting('site_name', 'Kazinst')" :description="__('shop.blog_sub')"
    :canonical="$posts->currentPage() > 1 ? $posts->url($posts->currentPage()) : localized_url('blog')"
    :alternates="collect(config('shop.locales'))->mapWithKeys(fn ($l) => [$l => localized_url('blog', $l)])->all()">
    <div class="container-x py-8">
        <x-breadcrumbs :items="[[__('shop.blog'), null]]" />
        <h1 class="mt-4 text-2xl font-semibold text-ink-950 sm:text-3xl">{{ __('shop.blog') }}</h1>
        <p class="mt-2 max-w-2xl text-sm text-ink-500">{{ __('shop.blog_sub') }}</p>

        @if ($posts->isEmpty())
            <p class="mt-10 rounded-[var(--radius-card)] bg-ink-50 p-8 text-center text-sm text-ink-500">{{ __('shop.blog_empty') }}</p>
        @else
            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $post)
                    <x-post-card :post="$post" :featured="$loop->first && $posts->onFirstPage()" />
                @endforeach
            </div>
            <div class="mt-10">{{ $posts->links() }}</div>
        @endif
    </div>
</x-layouts.shop>
