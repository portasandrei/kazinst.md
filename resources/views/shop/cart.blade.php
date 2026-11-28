<x-layouts.shop :title="__('shop.cart_title').' | '.setting('site_name', 'Kazinst')" :noindex="true">
    <div class="container-x pt-6">
        <x-breadcrumbs :items="[[__('shop.cart_title'), null]]" />
        <h1 class="mt-5 text-[1.75rem] font-bold text-ink-950 sm:text-3xl">{{ __('shop.cart_title') }}</h1>
        <div class="mt-6"><livewire:shop.cart-page /></div>
    </div>
</x-layouts.shop>
