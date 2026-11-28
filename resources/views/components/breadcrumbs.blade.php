@props(['items'])
{{-- $items: [[label, url|null], ...] — renders visible crumbs + BreadcrumbList JSON-LD. --}}
@php
    $all = array_merge([[__('shop.home'), localized_url('')]], $items);
    $ld = [
        '@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
        'itemListElement' => collect($all)->values()->map(fn ($c, $i) => array_filter([
            '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1] ?? null,
        ]))->all(),
    ];
@endphp
<nav aria-label="Breadcrumb" class="scrollbar-none -mx-4 overflow-x-auto px-4 text-[0.8125rem] text-ink-500">
    <ol class="flex items-center gap-1.5 whitespace-nowrap">
        @foreach ($all as $i => [$label, $url])
            <li class="flex items-center gap-1.5">
                @if ($i > 0)<x-icon name="chevron-right" class="size-3.5 text-ink-300" />@endif
                @if ($url && $i < count($all) - 1)
                    <a href="{{ $url }}" class="hover:text-ink-900">{{ $label }}</a>
                @else
                    <span class="text-ink-800" aria-current="page">{{ $label }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
