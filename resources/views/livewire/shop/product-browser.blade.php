<div x-data="{ filtersOpen: false }" class="grid gap-8 lg:grid-cols-[16rem_1fr]">
    {{-- Filters --}}
    <aside :class="filtersOpen ? 'fixed inset-0 z-50 flex' : 'hidden lg:block'" class="lg:static lg:z-auto">
        <div class="absolute inset-0 bg-ink-950/40 lg:hidden" @click="filtersOpen = false"></div>
        <div class="relative ml-auto flex h-full w-[88%] max-w-sm flex-col overflow-y-auto bg-ink-50 p-5 lg:sticky lg:top-32 lg:h-auto lg:max-h-[calc(100vh-9rem)] lg:w-auto lg:max-w-none lg:bg-transparent lg:p-0">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-base font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">{{ __('shop.filters') }}</h2>
                @if ($activeCount)
                    <button type="button" wire:click="clearFilters" class="text-xs font-semibold text-ember-700 hover:underline">{{ __('shop.clear_filters') }}</button>
                @endif
                <button type="button" class="grid size-9 place-items-center rounded-full hover:bg-ink-100 lg:hidden" @click="filtersOpen = false"><x-icon name="x" /></button>
            </div>

            <div class="space-y-5">
                <label class="flex cursor-pointer items-center gap-2.5 text-sm font-medium">
                    <input type="checkbox" wire:model.live="inStockOnly" class="size-4 rounded border-ink-300 text-ember-500 focus:ring-ember-500">
                    {{ __('shop.only_in_stock') }}
                </label>

                <div>
                    <p class="mb-2 text-sm font-semibold">{{ __('shop.price') }}, {{ __('shop.currency_short') }}</p>
                    <div class="flex items-center gap-2">
                        <input type="number" inputmode="numeric" wire:model.live.debounce.600ms="min" placeholder="{{ $priceRange?->lo ? floor($priceRange->lo) : __('shop.from') }}" class="field py-2" aria-label="{{ __('shop.from') }}">
                        <span class="text-ink-400">—</span>
                        <input type="number" inputmode="numeric" wire:model.live.debounce.600ms="max" placeholder="{{ $priceRange?->hi ? ceil($priceRange->hi) : __('shop.to') }}" class="field py-2" aria-label="{{ __('shop.to') }}">
                    </div>
                </div>

                @foreach ($facets as $attr)
                    <div x-data="{ more: false }" wire:key="attr-{{ $attr->id }}">
                        <p class="mb-2 text-sm font-semibold">{{ $attr->name }}</p>
                        <div class="space-y-1.5">
                            @foreach ($attr->values->sortByDesc('count') as $i => $v)
                                <label wire:key="v-{{ $v->id }}" @if ($loop->index >= 6) x-show="more" x-cloak @endif class="flex cursor-pointer items-center gap-2.5 text-sm text-ink-700">
                                    <input type="checkbox" @checked(in_array($v->id, $filters)) wire:click="toggleFilter({{ $v->id }})" class="size-4 rounded border-ink-300 text-ember-500 focus:ring-ember-500">
                                    <span class="flex-1">{{ $v->value }}</span>
                                    <span class="text-xs text-ink-400 tabular-nums">{{ $v->count }}</span>
                                </label>
                            @endforeach
                        </div>
                        @if ($attr->values->count() > 6)
                            <button type="button" @click="more = !more" class="mt-1.5 text-xs font-semibold text-ember-700" x-text="more ? '−' : '+ {{ $attr->values->count() - 6 }}'"></button>
                        @endif
                    </div>
                @endforeach
            </div>
            <button type="button" class="btn-primary mt-6 w-full lg:hidden" @click="filtersOpen = false">{{ __('shop.show_results') }} ({{ $products->total() }})</button>
        </div>
    </aside>

    {{-- Results --}}
    <div>
        <div class="mb-4 flex items-center justify-between gap-3">
            <p class="whitespace-nowrap text-sm text-ink-600">{{ __('shop.products_count', ['count' => $products->total()]) }}</p>
            <div class="flex items-center gap-2">
                <button type="button" class="btn-ghost btn-sm h-9 lg:hidden" @click="filtersOpen = true">
                    <x-icon name="filter" class="size-4" /> {{ __('shop.filters') }} @if ($activeCount)<span class="chip bg-ember-500 px-1.5 text-white">{{ $activeCount }}</span>@endif
                </button>
                <label class="sr-only" for="sort">{{ __('shop.sort') }}</label>
                <select id="sort" wire:model.live="sort" class="field h-9 w-auto py-0 pr-8 text-[0.8125rem]">
                    @foreach (['popular', 'price_asc', 'price_desc', 'new', 'name'] as $s)
                        <option value="{{ $s }}">{{ __('shop.sort_'.$s) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div wire:loading.class="opacity-50" wire:target="sort,min,max,inStockOnly,toggleFilter,clearFilters,gotoPage,nextPage,previousPage" class="transition-opacity">
            @if ($products->isEmpty())
                <div class="rounded-3xl bg-white p-10 text-center ring-1 ring-ink-200/70">
                    <p class="text-ink-600">{{ __('shop.no_results') }}</p>
                    <button type="button" class="btn-primary mt-5" @click="$dispatch('open-chat')"><x-icon name="chat" class="size-4" /> {{ __('shop.chat_title') }}</button>
                </div>
            @else
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                    @foreach ($products as $p)
                        <x-product-card :product="$p" :eager="$loop->index < 4" wire:key="p-{{ $p->id }}" />
                    @endforeach
                </div>
                <div class="mt-8">{{ $products->onEachSide(1)->links() }}</div>
            @endif
        </div>
    </div>
</div>
