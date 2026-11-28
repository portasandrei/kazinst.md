<x-layouts.shop :title="__('shop.search').($q ? ': '.$q : '').' | '.setting('site_name', 'Kazinst')" :noindex="true">
    <div class="container-x pt-6">
        <x-breadcrumbs :items="[[__('shop.search'), null]]" />
        <h1 class="mt-5 text-[1.75rem] font-bold text-ink-950 sm:text-3xl">{{ $q ? __('shop.search_results', ['q' => $q]) : __('shop.search') }}</h1>
        <div class="mt-6"><livewire:shop.product-browser :search="$q" /></div>
    </div>
</x-layouts.shop>
