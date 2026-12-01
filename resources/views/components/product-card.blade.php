@props(['product', 'eager' => false, 'priority' => false])
@php($p = $product)
<article class="group relative flex flex-col rounded-[var(--radius-card)] bg-white p-3 ring-1 ring-ink-200/70 transition duration-300 hover:shadow-[var(--shadow-lift)] hover:ring-ink-300/80">
    <a href="{{ $p->url() }}" class="relative block aspect-square overflow-hidden rounded-xl bg-ink-50">
        <img src="{{ $p->imageUrl(320) }}"
             srcset="{{ $p->imageUrl(320) }} 320w, {{ $p->imageUrl(480) }} 480w"
             sizes="(min-width: 1280px) 18vw, (min-width: 768px) 30vw, 46vw"
             alt="{{ $p->image_alt ?: $p->name }}" width="480" height="480"
             loading="{{ $eager ? 'eager' : 'lazy' }}" @if ($priority) fetchpriority="high" @endif decoding="async"
             class="size-full object-contain p-3 mix-blend-multiply transition duration-500 group-hover:scale-[1.04]">
        @if ($pct = $p->discountPercent())
            <span class="chip absolute left-2 top-2 bg-ember-500 text-white">−{{ $pct }}%</span>
        @endif
    </a>
    <div class="flex flex-1 flex-col px-1 pt-3">
        <h3 class="line-clamp-2 min-h-[2.6rem] text-[0.9rem] font-medium leading-snug text-ink-900" style="font-family: var(--font-sans); letter-spacing: 0">
            <a href="{{ $p->url() }}" class="after:absolute after:inset-0 after:content-['']">{{ $p->name }}</a>
        </h3>
        <div class="mt-auto flex items-end justify-between gap-2 pt-3">
            <div class="min-w-0">
                @if ($p->price)
                    @if ($p->isOnSale())
                        <div class="whitespace-nowrap text-xs text-ink-500 line-through">{{ format_price($p->regular_price) }}</div>
                    @endif
                    <div class="whitespace-nowrap text-[0.95rem] font-semibold tabular-nums sm:text-[1.05rem] {{ $p->isOnSale() ? 'text-ember-700' : 'text-ink-950' }}">{{ format_price($p->price) }}</div>
                @else
                    <div class="text-sm font-medium text-ink-600">{{ __('shop.price_on_request') }}</div>
                @endif
                <div @class(['mt-0.5 flex items-center gap-1 text-xs',
                    'text-moss-700' => $p->stock_status === 'instock',
                    'text-amber-600' => $p->stock_status === 'onbackorder',
                    'text-ink-500' => $p->stock_status === 'outofstock'])>
                    <span class="size-1.5 rounded-full bg-current"></span>{{ __('shop.'.$p->stock_status) }}
                </div>
            </div>
            @if ($p->price && $p->inStock())
                <button type="button" x-data="{ done: false }"
                        @click="Livewire.dispatch('cart-add', { id: {{ $p->id }} }); done = true; setTimeout(() => done = false, 1800)"
                        class="relative z-10 grid size-9 shrink-0 place-items-center rounded-full bg-ink-900 sm:size-10 text-white transition hover:bg-ember-500 active:scale-95"
                        :class="done && '!bg-moss-600'" aria-label="{{ __('shop.add_to_cart') }}: {{ $p->name }}">
                    <x-icon name="cart" class="size-[1.1rem]" x-show="!done" />
                    <x-icon name="check" class="size-[1.1rem]" x-show="done" x-cloak />
                </button>
            @endif
        </div>
    </div>
</article>
