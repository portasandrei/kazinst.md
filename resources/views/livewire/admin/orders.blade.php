@php($tones = ['new' => 'ember', 'confirmed' => 'frost', 'shipped' => 'amber', 'completed' => 'moss', 'cancelled' => 'ink'])
<div>
    <x-admin.header title="Comenzi" :subtitle="$orders->total().' comenzi'" />
    <div class="grid gap-6 xl:grid-cols-[1fr_26rem]">
        <div class="adm-card overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-ink-100 p-4 sm:flex-row">
                <input wire:model.live.debounce.300ms="search" type="search" class="field" placeholder="Număr, nume sau telefon…">
                <select wire:model.live="status" class="field sm:w-44"><option value="">Toate</option>@foreach (\App\Models\Order::STATUSES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[44rem]">
                    <thead class="border-b border-ink-100 bg-ink-50/60"><tr>
                        <x-admin.th>Comandă</x-admin.th><x-admin.th>Client</x-admin.th>
                        <x-admin.th column="total" :sort-by="$sortBy" :sort-dir="$sortDir" align="right">Total</x-admin.th>
                        <x-admin.th>Status</x-admin.th><x-admin.th column="date" :sort-by="$sortBy" :sort-dir="$sortDir">Data</x-admin.th>
                    </tr></thead>
                    <tbody class="divide-y divide-ink-100">
                        @forelse ($orders as $o)
                            <tr wire:click="open({{ $o->id }})" wire:key="o-{{ $o->id }}" @class(['cursor-pointer hover:bg-ink-50/60', 'bg-ember-50/60' => $openId === $o->id])>
                                <td class="adm-td font-mono text-xs">{{ $o->number }}<span class="block font-sans text-ink-400">{{ $o->items_count }} poziții</span></td>
                                <td class="adm-td"><span class="font-medium">{{ $o->customer_name }}</span><span class="block text-xs tabular-nums text-ink-500">{{ $o->customer_phone }}</span></td>
                                <td class="adm-td text-right font-semibold tabular-nums">{{ format_price($o->total) }}</td>
                                <td class="adm-td"><x-admin.badge :tone="$tones[$o->status] ?? 'ink'">{{ \App\Models\Order::STATUSES[$o->status] ?? $o->status }}</x-admin.badge></td>
                                <td class="adm-td whitespace-nowrap text-xs text-ink-500">{{ $o->created_at->format('d.m.Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-12 text-center text-sm text-ink-500">Nicio comandă încă.</td></tr>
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
                        <div><p class="font-mono text-sm font-semibold">{{ $current->number }}</p><p class="text-xs text-ink-500">{{ $current->created_at->format('d.m.Y H:i') }} · {{ strtoupper($current->locale) }}</p></div>
                        <select wire:change="setStatus({{ $current->id }}, $event.target.value)" class="field w-36 py-1.5 text-xs">
                            @foreach (\App\Models\Order::STATUSES as $k => $v)<option value="{{ $k }}" @selected($current->status === $k)>{{ $v }}</option>@endforeach
                        </select>
                    </div>
                    <dl class="mt-4 space-y-1.5 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">Client</dt><dd class="font-medium">{{ $current->customer_name }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">Telefon</dt><dd><a href="{{ tel_href($current->customer_phone) }}" class="font-semibold tabular-nums text-ember-700">{{ $current->customer_phone }}</a></dd></div>
                        @if ($current->customer_email)<div class="flex justify-between gap-3"><dt class="text-ink-500">Email</dt><dd><a href="mailto:{{ $current->customer_email }}" class="text-ember-700 hover:underline">{{ $current->customer_email }}</a></dd></div>@endif
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">Emailuri</dt><dd @class(['text-right text-xs', 'text-rust-600' => $current->mail_error])>magazin {{ $current->admin_mailed_at ? '✓' : '✗' }} · client {{ $current->customer_mailed_at ? '✓' : '✗' }}@if ($current->mail_error)<br>{{ $current->mail_error }}@endif</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">Livrare</dt><dd>{{ $current->delivery === 'courier' ? 'La adresă' : 'Ridicare' }}</dd></div>
                        @if ($current->address)<div class="flex justify-between gap-3"><dt class="text-ink-500">Adresă</dt><dd class="text-right">{{ $current->city }}, {{ $current->address }}</dd></div>@endif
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
                    <div class="mt-3 flex justify-between text-base font-semibold"><span>Total</span><span class="tabular-nums">{{ format_price($current->total) }}</span></div>
                    <label class="label mt-5" for="on">Notă internă</label>
                    <textarea id="on" wire:model="adminNote" rows="3" class="field"></textarea>
                    <button wire:click="saveNote" class="btn-dark btn-sm mt-2">Salvează nota</button>
                </div>
            @else
                <div class="adm-card p-10 text-center text-sm text-ink-500">Selectați o comandă.</div>
            @endif
        </aside>
    </div>
</div>
