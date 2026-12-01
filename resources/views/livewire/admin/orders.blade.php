@php($tones = \App\Models\Order::STATUS_TONES)
<div x-data="{ del: null }" @keydown.escape.window="del = null">
    <x-admin.header title="{{ __('Orders') }}" :subtitle="trans_choice(':count order|:count orders', $orders->total())" />
    <div class="grid gap-6 xl:grid-cols-[1fr_26rem]">
        <div class="adm-card overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-ink-100 p-4 sm:flex-row">
                <input wire:model.live.debounce.300ms="search" type="search" class="field" placeholder="{{ __('Number, name or phone…') }}">
                <select wire:model.live="status" class="field sm:w-44"><option value="">{{ __('All') }}</option>@foreach (\App\Models\Order::statuses() as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[44rem]">
                    <thead class="border-b border-ink-100 bg-ink-50/60"><tr>
                        <x-admin.th>{{ __('Order') }}</x-admin.th><x-admin.th>{{ __('Customer') }}</x-admin.th>
                        <x-admin.th column="total" :sort-by="$sortBy" :sort-dir="$sortDir" align="right">{{ __('Total') }}</x-admin.th>
                        <x-admin.th>{{ __('Status') }}</x-admin.th><x-admin.th column="date" :sort-by="$sortBy" :sort-dir="$sortDir">{{ __('Date') }}</x-admin.th><th class="w-10"></th>
                    </tr></thead>
                    <tbody class="divide-y divide-ink-100">
                        @forelse ($orders as $o)
                            <tr wire:click="open({{ $o->id }})" wire:key="o-{{ $o->id }}" @class(['cursor-pointer hover:bg-ink-50/60', 'bg-ember-50/60' => $openId === $o->id])>
                                <td class="adm-td font-mono text-xs">{{ $o->number }}<span class="block font-sans text-ink-400">{{ trans_choice(':count item|:count items', $o->items_count) }}</span></td>
                                <td class="adm-td"><span class="font-medium">{{ $o->customer_name }}</span><span class="block text-xs tabular-nums text-ink-500">{{ $o->customer_phone }}</span></td>
                                <td class="adm-td text-right font-semibold tabular-nums">{{ format_price($o->total) }}</td>
                                <td class="adm-td"><x-admin.badge :tone="$tones[$o->status] ?? 'ink'" dot>{{ \App\Models\Order::statuses()[$o->status] ?? $o->status }}</x-admin.badge></td>
                                <td class="adm-td whitespace-nowrap text-xs text-ink-500">{{ $o->created_at->format('d.m.Y H:i') }}</td>
                                <td class="adm-td text-right"><button type="button" @click.stop="del = @js(['id' => $o->id, 'number' => $o->number, 'customer' => $o->customer_name, 'total' => format_price($o->total), 'restock' => in_array($o->status, ['new', 'confirmed'], true)])" class="inline-grid size-8 place-items-center rounded-lg text-ink-400 hover:bg-rust-50 hover:text-rust-600" aria-label="{{ __('Delete order :number', ['number' => $o->number]) }}" title="{{ __('Delete') }}"><x-icon name="trash" class="size-4" /></button></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-ink-500">{{ __('No orders yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-ink-100 p-4">{{ $orders->links() }}</div>
        </div>

        <aside class="xl:sticky xl:top-8 xl:self-start">
            @if ($current)
                <div class="adm-card p-5">
                    <div class="flex items-start justify-between">
                        <div><p class="flex items-center gap-2 font-mono text-sm font-semibold">{{ $current->number }} <x-admin.badge :tone="$tones[$current->status] ?? 'ink'" dot class="font-sans">{{ \App\Models\Order::statuses()[$current->status] ?? $current->status }}</x-admin.badge></p><p class="text-xs text-ink-500">{{ $current->created_at->format('d.m.Y H:i') }} · {{ strtoupper($current->locale) }}</p></div>
                        <select wire:change="setStatus({{ $current->id }}, $event.target.value)" class="field w-36 py-1.5 text-xs">
                            @foreach (\App\Models\Order::statuses() as $k => $v)<option value="{{ $k }}" @selected($current->status === $k)>{{ $v }}</option>@endforeach
                        </select>
                    </div>
                    <dl class="mt-4 space-y-1.5 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">{{ __('Customer') }}</dt><dd class="font-medium">{{ $current->customer_name }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">{{ __('Phone') }}</dt><dd><a href="{{ tel_href($current->customer_phone) }}" class="font-semibold tabular-nums text-ember-700">{{ $current->customer_phone }}</a></dd></div>
                        @if ($current->customer_email)<div class="flex justify-between gap-3"><dt class="text-ink-500">{{ __('Email') }}</dt><dd><a href="mailto:{{ $current->customer_email }}" class="text-ember-700 hover:underline">{{ $current->customer_email }}</a></dd></div>@endif
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">{{ __('Emails') }}</dt><dd @class(['text-right text-xs', 'text-rust-600' => $current->mail_error])>magazin {{ $current->admin_mailed_at ? '✓' : '✗' }} · client {{ $current->customer_mailed_at ? '✓' : '✗' }}@if ($current->mail_error)<br>{{ $current->mail_error }}@endif</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">{{ __('Delivery') }}</dt><dd>{{ $current->delivery === 'courier' ? __('Courier') : __('Pickup') }}</dd></div>
                        @if ($current->address)<div class="flex justify-between gap-3"><dt class="text-ink-500">{{ __('Address') }}</dt><dd class="text-right">{{ $current->city }}, {{ $current->address }}</dd></div>@endif
                    </dl>
                    @if ($current->note)<p class="mt-3 rounded-lg bg-ink-50 p-3 text-sm">{{ $current->note }}</p>@endif
                    <ul class="mt-4 divide-y divide-ink-100 border-y border-ink-100 text-sm">
                        @foreach ($current->items as $it)
                            <li class="flex justify-between gap-3 py-2">
                                <span class="min-w-0">@if ($it->product)<a href="{{ route('admin.products.edit', $it->product_id) }}" wire:navigate class="hover:text-ember-700">{{ $it->name }}</a>@else{{ $it->name }}@endif <span class="text-ink-400">× {{ $it->qty }}</span></span>
                                <span class="shrink-0 tabular-nums">{{ format_price($it->total) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-3 flex justify-between text-base font-semibold"><span>{{ __('Total') }}</span><span class="tabular-nums">{{ format_price($current->total) }}</span></div>
                    <label class="label mt-5" for="on">{{ __('Internal note') }}</label>
                    <textarea id="on" wire:model="adminNote" rows="3" class="field"></textarea>
                    <button wire:click="saveNote" class="btn-dark btn-sm mt-2">{{ __('Save note') }}</button>
                    <button type="button" @click="del = @js(['id' => $current->id, 'number' => $current->number, 'customer' => $current->customer_name, 'total' => format_price($current->total), 'restock' => in_array($current->status, ['new', 'confirmed'], true)])"
                            class="btn-ghost mt-5 w-full text-rust-600 ring-rust-200 hover:bg-rust-50 hover:ring-rust-400"><x-icon name="trash" class="size-4" /> {{ __('Delete order') }}</button>
                </div>
            @else
                <div class="adm-card p-10 text-center text-sm text-ink-500">{{ __('Select an order.') }}</div>
            @endif
        </aside>
    </div>
    {{-- Delete confirmation --}}
    <div x-show="del" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-ink-950/50 p-4" x-transition.opacity @click.self="del = null">
        <template x-if="del">
        <div role="alertdialog" aria-modal="true" aria-labelledby="del-title" aria-describedby="del-text"
             class="w-full max-w-md rounded-2xl bg-white p-6 shadow-[var(--shadow-pop)]"
             x-init="$nextTick(() => $refs.cancelDelete.focus())">
            <span class="grid size-11 place-items-center rounded-full bg-rust-50 text-rust-600"><x-icon name="trash" class="size-5" /></span>
            <h2 id="del-title" class="mt-4 text-lg font-semibold text-ink-950">{{ __('Delete order') }} <span class="font-mono" x-text="del?.number"></span>?</h2>
            <p id="del-text" class="mt-1 text-sm text-ink-600">
                <span x-text="del?.customer"></span> · <span class="font-semibold tabular-nums" x-text="del?.total"></span><br>
                {{ __('The order and its products are removed permanently. This cannot be undone.') }}
            </p>
            <label class="mt-4 flex items-start gap-2.5 rounded-xl bg-ink-50 p-3 text-sm text-ink-700">
                <input type="checkbox" x-model="del.restock" class="mt-0.5 size-4 rounded border-ink-300 text-ember-500">
                <span>{{ __('Return the products to stock') }}<span class="block text-xs text-ink-500">{{ __('Use this when the goods did not leave the shop (new or confirmed orders).') }}</span></span>
            </label>
            <div class="mt-6 grid grid-cols-2 gap-2">
                <button type="button" x-ref="cancelDelete" @click="del = null" class="btn-ghost h-11">{{ __('Cancel') }}</button>
                <button type="button" @click="$wire.delete(del.id, del.restock).then(() => del = null)" wire:loading.attr="disabled" wire:target="delete"
                        class="btn h-11 bg-rust-600 text-white hover:bg-rust-700">{{ __('Delete permanently') }}</button>
            </div>
        </div>
        </template>
    </div>
</div>
