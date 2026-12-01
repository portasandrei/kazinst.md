<div>
    <x-admin.header title="{{ __('Products') }}" :subtitle="trans_choice(':count product|:count products', $products->total(), ['count' => number_format($products->total(), 0, ',', ' ')])">
        <x-slot:actions>
            @if ($canCommerce)
                <a href="{{ route('admin.products.create') }}" wire:navigate class="btn-primary h-10"><x-icon name="plus" class="size-4" /> {{ __('New product') }}</a>
            @endif
        </x-slot:actions>
    </x-admin.header>

    <div class="adm-card overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-ink-100 p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-400" />
                <input wire:model.live.debounce.300ms="search" type="search" class="field pl-9" placeholder="{{ __('Search by name or SKU…') }}">
            </div>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:flex">
                <select wire:model.live="category" class="field lg:w-52">
                    <option value="">{{ __('All categories') }}</option>
                    @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->parent_id ? '— ' : '' }}{{ $c->getTranslation('name', 'ro') }}</option>@endforeach
                </select>
                <select wire:model.live="status" class="field lg:w-36"><option value="">{{ __('Any status') }}</option><option value="published">{{ __('Published') }}</option><option value="draft">{{ __('Drafts') }}</option></select>
                <select wire:model.live="stock" class="field lg:w-40">
                    <option value="">{{ __('Any stock') }}</option><option value="instock">{{ __('In stock') }}</option><option value="onbackorder">{{ __('On backorder') }}</option><option value="outofstock">{{ __('Out of stock') }}</option><option value="low">{{ __('Low stock') }}</option>
                </select>
                <select wire:model.live="seo" class="field lg:w-48">
                    <option value="">{{ __('Content quality') }}</option><option value="missing_title">{{ __('No SEO title') }}</option><option value="missing_desc">{{ __('No meta description') }}</option>
                    <option value="no_description">{{ __('No description') }}</option><option value="no_image">{{ __('No image') }}</option><option value="sale">{{ __('On sale') }}</option>
                </select>
            </div>
        </div>

        @if ($selected && $canCommerce)
            <div class="flex flex-wrap items-center gap-2 border-b border-ink-100 bg-ember-50 px-4 py-2.5 text-sm">
                <span class="font-medium">{{ count($selected) }} selectate</span>
                <button wire:click="bulk('publish')" class="btn-ghost btn-sm bg-white">{{ __('Publish') }}</button>
                <button wire:click="bulk('draft')" class="btn-ghost btn-sm bg-white">{{ __('Draft') }}</button>
                <button wire:click="bulk('instock')" class="btn-ghost btn-sm bg-white">{{ __('In stock') }}</button>
                <button wire:click="bulk('outofstock')" class="btn-ghost btn-sm bg-white">{{ __('Out of stock') }}</button>
                @if (auth()->user()->hasAbility('admin'))
                    <button wire:click="bulk('delete')" wire:confirm="{{ __('Permanently delete :count products? This cannot be undone.', ['count' => count($selected)]) }}" class="btn-sm btn ml-auto bg-rust-600 text-white hover:bg-rust-600/90">{{ __('Delete') }}</button>
                @endif
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full min-w-[56rem]">
                <thead class="border-b border-ink-100 bg-ink-50/60">
                    <tr>
                        @if ($canCommerce)<th class="w-10 px-4"><input type="checkbox" class="size-4 rounded border-ink-300 text-ember-500" x-on:change="$wire.selected = $event.target.checked ? @js($products->pluck('id')->map(fn ($i) => (string) $i)) : []"></th>@endif
                        <x-admin.th column="name" :sort-by="$sortBy" :sort-dir="$sortDir">{{ __('Product') }}</x-admin.th>
                        <x-admin.th column="sku" :sort-by="$sortBy" :sort-dir="$sortDir">{{ __('SKU') }}</x-admin.th>
                        <x-admin.th column="price" :sort-by="$sortBy" :sort-dir="$sortDir" align="right">{{ __('Price') }}</x-admin.th>
                        <x-admin.th column="stock" :sort-by="$sortBy" :sort-dir="$sortDir">{{ __('Stock') }}</x-admin.th>
                        <x-admin.th>{{ __('Category') }}</x-admin.th>
                        <x-admin.th>SEO</x-admin.th>
                        <x-admin.th column="updated" :sort-by="$sortBy" :sort-dir="$sortDir">{{ __('Updated') }}</x-admin.th>
                        <th class="w-20"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100">
                    @forelse ($products as $p)
                        <tr class="hover:bg-ink-50/60" wire:key="row-{{ $p->id }}">
                            @if ($canCommerce)<td class="px-4"><input type="checkbox" value="{{ $p->id }}" wire:model.live="selected" class="size-4 rounded border-ink-300 text-ember-500"></td>@endif
                            <td class="adm-td">
                                <a href="{{ route('admin.products.edit', $p) }}" wire:navigate class="flex items-center gap-3">
                                    <img src="{{ $p->imageUrl(160) }}" alt="" width="40" height="40" loading="lazy" class="size-10 shrink-0 rounded-lg bg-ink-50 object-contain mix-blend-multiply">
                                    <span class="min-w-0">
                                        <span class="line-clamp-1 font-medium text-ink-900 hover:text-ember-700">{{ $p->getTranslation('name', 'ro') }}</span>
                                        @if ($p->status === 'draft')<x-admin.badge tone="orange" dot>{{ __('Draft') }}</x-admin.badge>@endif
                                        @if ($p->is_featured)<x-admin.badge tone="ember">{{ __('Featured') }}</x-admin.badge>@endif
                                    </span>
                                </a>
                            </td>
                            <td class="adm-td font-mono text-xs text-ink-600">{{ $p->sku }}</td>
                            <td class="adm-td text-right tabular-nums">
                                @if ($p->isOnSale())<span class="block text-xs text-ink-400 line-through">{{ format_price($p->regular_price) }}</span><span class="font-semibold text-ember-700">{{ format_price($p->price) }}</span>
                                @else<span class="font-medium">{{ format_price($p->price) }}</span>@endif
                            </td>
                            <td class="adm-td">
                                <x-admin.badge :tone="['instock' => 'moss', 'onbackorder' => 'amber', 'outofstock' => 'rust'][$p->stock_status] ?? 'ink'">
                                    {{ \App\Models\Product::STOCK_STATUSES[$p->stock_status] ?? $p->stock_status }}{{ $p->manage_stock ? ' · '.$p->stock_qty : '' }}
                                </x-admin.badge>
                            </td>
                            <td class="adm-td max-w-[12rem] truncate text-ink-600">{{ $p->canonicalCategory()?->name }}</td>
                            <td class="adm-td">
                                @php($score = (int) (bool) $p->seo_title + (int) (bool) $p->seo_description + (int) (bool) $p->description + (int) (bool) $p->image)
                                <span class="flex gap-0.5" title="{{ __('SEO title, meta description, description, image') }}">
                                    @for ($i = 0; $i < 4; $i++)<span @class(['h-1.5 w-3 rounded-full', 'bg-moss-600' => $i < $score && $score >= 3, 'bg-amber-600' => $i < $score && $score < 3, 'bg-ink-200' => $i >= $score])></span>@endfor
                                </span>
                            </td>
                            <td class="adm-td whitespace-nowrap text-xs text-ink-500">{{ $p->updated_at?->format('d.m.Y') }}</td>
                            <td class="adm-td">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ $p->url('ro') }}" target="_blank" rel="noopener" class="grid size-8 place-items-center rounded-lg text-ink-400 hover:bg-ink-100 hover:text-ink-800" title="{{ __('View on site') }}"><x-icon name="eye" class="size-4" /></a>
                                    @if ($canCommerce)
                                        <button wire:click="duplicate({{ $p->id }})" class="grid size-8 place-items-center rounded-lg text-ink-400 hover:bg-ink-100 hover:text-ink-800" title="{{ __('Duplicate') }}"><x-icon name="layers" class="size-4" /></button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-12 text-center text-sm text-ink-500">{{ __('No products found.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-ink-100 p-4">{{ $products->links() }}</div>
    </div>
</div>
