@php
    $u = auth()->user();
    $kpis = array_filter([
        $u->hasAbility('leads') ? ['Lead-uri noi', $stats['leads_new'], $stats['leads_30'].' în 30 zile', 'inbox', route('admin.leads', ['status' => 'new']), $stats['leads_new'] > 0] : null,
        $u->hasAbility('orders') ? ['Comenzi noi', $stats['orders_new'], format_price($stats['revenue_30']).' în 30 zile', 'receipt', route('admin.orders'), $stats['orders_new'] > 0] : null,
        ['Produse publicate', number_format($stats['products'], 0, ',', ' '), $stats['drafts'].' ciorne · '.$stats['sale'].' la reducere', 'box', route('admin.products'), false],
        $u->hasAbility('stock') ? ['Lipsă / stoc redus', $stats['out'].' / '.$stats['low'], 'necesită atenție', 'alert', route('admin.stock', ['filter' => 'out']), $stats['low'] > 0] : null,
    ]);
    $max = max(1, $leadSeries->max('c'));
@endphp
<div>
    <x-admin.header :title="'Bună, '.explode(' ', $u->name)[0]" :subtitle="now()->translatedFormat('l, d F Y').' · '.$u->role->label()" />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($kpis as [$label, $value, $sub, $icon, $href, $hot])
            <a href="{{ $href }}" wire:navigate class="adm-card group p-5 transition hover:ring-ink-300">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-ink-500">{{ $label }}</span>
                    <span @class(['grid size-9 place-items-center rounded-xl', 'bg-ember-500 text-white' => $hot, 'bg-ink-100 text-ink-600' => ! $hot])><x-icon :name="$icon" class="size-[1.1rem]" /></span>
                </div>
                <p class="mt-3 text-[1.9rem] font-semibold leading-none tabular-nums text-ink-950">{{ $value }}</p>
                <p class="mt-2 text-xs text-ink-500">{{ $sub }}</p>
            </a>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1.4fr_1fr]">
        @if ($u->hasAbility('leads'))
            <section class="adm-card p-5">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">Lead-uri recente</h2>
                    <a href="{{ route('admin.leads') }}" wire:navigate class="text-sm font-medium text-ember-700">Toate</a>
                </div>
                <div class="mb-5 flex h-16 items-end gap-1" role="img" aria-label="Lead-uri pe zi, ultimele 14 zile">
                    @foreach ($leadSeries as $pt)
                        <div class="group relative flex-1">
                            <div class="rounded-t bg-ember-400/80 transition group-hover:bg-ember-600" style="height: {{ max(3, $pt['c'] / $max * 64) }}px"></div>
                            <span class="pointer-events-none absolute -top-7 left-1/2 hidden -translate-x-1/2 whitespace-nowrap rounded bg-ink-950 px-1.5 py-0.5 text-[0.65rem] text-white group-hover:block">{{ \Carbon\Carbon::parse($pt['d'])->format('d.m') }}: {{ $pt['c'] }}</span>
                        </div>
                    @endforeach
                </div>
                <ul class="divide-y divide-ink-100">
                    @forelse ($recentLeads as $l)
                        <li class="flex items-center gap-3 py-2.5">
                            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-ink-100 text-ink-600"><x-icon :name="$l->source === 'chat' ? 'chat' : 'phone'" class="size-4" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">{{ $l->name }} · <a href="{{ tel_href($l->phone) }}" class="tabular-nums text-ember-700">{{ $l->phone }}</a></p>
                                <p class="truncate text-xs text-ink-500">{{ \App\Models\Lead::TYPES[$l->type] ?? $l->type }}{{ $l->message ? ' — '.$l->message : '' }}</p>
                            </div>
                            <div class="text-right">
                                <x-admin.badge :tone="['new' => 'ember', 'contacted' => 'frost', 'won' => 'moss', 'lost' => 'ink'][$l->status] ?? 'ink'">{{ \App\Models\Lead::STATUSES[$l->status] ?? $l->status }}</x-admin.badge>
                                <p class="mt-0.5 text-[0.7rem] text-ink-400">{{ $l->created_at->diffForHumans() }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-ink-500">Încă nu sunt lead-uri.</li>
                    @endforelse
                </ul>
            </section>
        @endif

        <div class="space-y-6">
            @if ($recentOrders->isNotEmpty())
                <section class="adm-card p-5">
                    <h2 class="mb-3 font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">Comenzi recente</h2>
                    <ul class="divide-y divide-ink-100 text-sm">
                        @foreach ($recentOrders as $o)
                            <li class="flex items-center justify-between gap-3 py-2">
                                <span><span class="font-mono text-xs">{{ $o->number }}</span> · {{ $o->customer_name }}</span>
                                <span class="font-semibold tabular-nums">{{ format_price($o->total) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
            @if ($lowStock->isNotEmpty())
                <section class="adm-card p-5">
                    <h2 class="mb-3 font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">Stoc redus</h2>
                    <ul class="divide-y divide-ink-100 text-sm">
                        @foreach ($lowStock as $p)
                            <li class="flex items-center justify-between gap-3 py-2"><a href="{{ route('admin.products.edit', $p) }}" wire:navigate class="truncate hover:text-ember-700">{{ $p->getTranslation('name', 'ro') }}</a><span class="font-semibold tabular-nums text-rust-600">{{ $p->stock_qty }}</span></li>
                        @endforeach
                    </ul>
                </section>
            @endif
            <section class="adm-card p-5">
                <h2 class="mb-3 font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">Sănătate SEO</h2>
                <div class="flex items-baseline gap-2">
                    <span class="text-2xl font-semibold tabular-nums">{{ $stats['products'] ? round(100 - $stats['no_seo'] / $stats['products'] * 100) : 0 }}%</span>
                    <span class="text-sm text-ink-500">produse cu meta descriere proprie</span>
                </div>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-ink-100"><div class="h-full rounded-full bg-moss-600" style="width: {{ $stats['products'] ? 100 - $stats['no_seo'] / $stats['products'] * 100 : 0 }}%"></div></div>
                <a href="{{ route('admin.products', ['seo' => 'missing_desc']) }}" wire:navigate class="mt-3 inline-block text-sm font-medium text-ember-700">Completează {{ $stats['no_seo'] }} produse →</a>
                <p class="mt-2 text-xs text-ink-500">Produsele fără meta descriere primesc una generată automat, dar textele scrise manual convertesc mai bine.</p>
            </section>
            @if ($topViewed->isNotEmpty())
                <section class="adm-card p-5">
                    <h2 class="mb-3 font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">Cele mai vizualizate</h2>
                    <ul class="space-y-2 text-sm">
                        @foreach ($topViewed as $p)<li class="flex justify-between gap-3"><span class="truncate">{{ $p->getTranslation('name', 'ro') }}</span><span class="tabular-nums text-ink-500">{{ $p->views }}</span></li>@endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
</div>
