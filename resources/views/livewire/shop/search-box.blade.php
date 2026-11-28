<form action="{{ localized_url('cautare') }}" method="get" role="search" class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
    <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 size-[1.1rem] -translate-y-1/2 text-ink-400" />
    <input type="search" name="q" wire:model.live.debounce.250ms="q" @focus="open = true" @input="open = true" autocomplete="off"
           placeholder="{{ __('shop.search_placeholder') }}" aria-label="{{ __('shop.search') }}"
           class="h-11 w-full rounded-full border-0 bg-ink-100 pl-11 pr-4 text-sm text-ink-900 ring-1 ring-transparent transition placeholder:text-ink-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-ember-500">
    @if (mb_strlen($term) >= 2)
        <div x-show="open" x-cloak x-transition.opacity.duration.150ms
             class="absolute inset-x-0 top-full z-50 mt-2 overflow-hidden rounded-2xl bg-white shadow-[var(--shadow-pop)] ring-1 ring-ink-200">
            @if ($categories->isNotEmpty())
                <div class="flex flex-wrap gap-1.5 border-b border-ink-100 p-3">
                    @foreach ($categories as $c)
                        <a href="{{ $c->url() }}" class="chip bg-ink-100 px-3 py-1 text-ink-800 hover:bg-ember-50 hover:text-ember-800">{{ $c->name }}</a>
                    @endforeach
                </div>
            @endif
            @forelse ($products as $p)
                <a href="{{ $p->url() }}" class="flex items-center gap-3 px-3 py-2.5 transition hover:bg-ink-50">
                    <img src="{{ $p->imageUrl(160) }}" alt="" width="48" height="48" class="size-12 shrink-0 rounded-lg bg-ink-50 object-contain mix-blend-multiply">
                    <span class="min-w-0 flex-1">
                        <span class="line-clamp-1 text-sm font-medium text-ink-900">{{ $p->name }}</span>
                        <span class="text-xs text-ink-500">{{ $p->sku }}</span>
                    </span>
                    <span class="shrink-0 text-sm font-semibold tabular-nums">{{ format_price($p->price) }}</span>
                </a>
            @empty
                <p class="px-4 py-5 text-sm text-ink-500">{{ __('shop.no_results') }}</p>
            @endforelse
            @if ($products->isNotEmpty())
                <button type="submit" class="flex w-full items-center justify-center gap-1 border-t border-ink-100 py-3 text-sm font-semibold text-ember-700 hover:bg-ink-50">
                    {{ __('shop.see_all_results') }} <x-icon name="arrow-right" class="size-4" />
                </button>
            @endif
        </div>
    @endif
</form>
