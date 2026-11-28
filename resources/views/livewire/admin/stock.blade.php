<div>
    <x-admin.header title="Stocuri & prețuri" subtitle="Editați direct în tabel — fiecare celulă se salvează la schimbare. Cantitate goală = stoc negestionat." />

    <div class="adm-card overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-ink-100 p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-400" />
                <input wire:model.live.debounce.300ms="search" type="search" class="field pl-9" placeholder="Caută după nume sau cod…">
            </div>
            <select wire:model.live="category" class="field lg:w-56">
                <option value="">Toate categoriile</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->parent_id ? '— ' : '' }}{{ $c->getTranslation('name', 'ro') }}</option>@endforeach
            </select>
            <select wire:model.live="filter" class="field lg:w-44">
                <option value="">Toate</option><option value="low">Stoc redus</option><option value="out">Lipsă stoc</option><option value="sale">Cu reducere</option><option value="noprice">Fără preț</option>
            </select>
            @if (auth()->user()->hasAbility('products'))
                <form wire:submit="applyPercent" class="flex gap-2">
                    <input wire:model="bulkPercent" class="field w-24 tabular-nums" placeholder="± %" aria-label="Procent">
                    <button class="btn-ghost h-10 whitespace-nowrap" wire:confirm="Modificați prețul regular pentru toate produsele filtrate ({{ $products->total() }})?">Aplică %</button>
                </form>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[60rem]">
                <thead class="border-b border-ink-100 bg-ink-50/60">
                    <tr>
                        <x-admin.th column="name" :sort-by="$sortBy" :sort-dir="$sortDir">Produs</x-admin.th>
                        <x-admin.th column="sku" :sort-by="$sortBy" :sort-dir="$sortDir">Cod</x-admin.th>
                        <x-admin.th column="price" :sort-by="$sortBy" :sort-dir="$sortDir">Preț regular</x-admin.th>
                        <x-admin.th>Preț redus</x-admin.th>
                        <x-admin.th column="stock" :sort-by="$sortBy" :sort-dir="$sortDir">Cantitate</x-admin.th>
                        <x-admin.th>Stare</x-admin.th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100">
                    @foreach ($products as $p)
                        <tr wire:key="s-{{ $p->id }}-{{ $p->updated_at?->timestamp }}" class="hover:bg-ink-50/60">
                            <td class="adm-td">
                                <a href="{{ route('admin.products.edit', $p) }}" wire:navigate class="line-clamp-1 font-medium hover:text-ember-700">{{ $p->getTranslation('name', 'ro') }}</a>
                            </td>
                            <td class="adm-td font-mono text-xs text-ink-600">{{ $p->sku }}</td>
                            <td class="adm-td w-36"><input type="number" step="0.01" min="0" value="{{ $p->regular_price !== null ? (float) $p->regular_price : '' }}" wire:change="updateCell({{ $p->id }}, 'regular_price', $event.target.value)" class="field py-1.5 text-right tabular-nums"></td>
                            <td class="adm-td w-36"><input type="number" step="0.01" min="0" value="{{ $p->sale_price !== null ? (float) $p->sale_price : '' }}" wire:change="updateCell({{ $p->id }}, 'sale_price', $event.target.value)" @class(['field py-1.5 text-right tabular-nums', 'ring-ember-300 bg-ember-50' => $p->sale_price])></td>
                            <td class="adm-td w-28"><input type="number" value="{{ $p->manage_stock ? $p->stock_qty : '' }}" placeholder="—" wire:change="updateCell({{ $p->id }}, 'stock_qty', $event.target.value)" @class(['field py-1.5 text-right tabular-nums', 'ring-rust-600/40 bg-rust-50' => $p->manage_stock && $p->stock_qty <= ($p->low_stock_threshold ?? 3)])></td>
                            <td class="adm-td w-40">
                                <select wire:change="updateCell({{ $p->id }}, 'stock_status', $event.target.value)" class="field py-1.5">
                                    @foreach (\App\Models\Product::STOCK_STATUSES as $k => $v)<option value="{{ $k }}" @selected($p->stock_status === $k)>{{ $v }}</option>@endforeach
                                </select>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-ink-100 p-4">{{ $products->links() }}</div>
    </div>
</div>
