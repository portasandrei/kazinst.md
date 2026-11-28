<div class="relative">
    <a href="{{ localized_url('cos') }}" class="relative grid size-11 place-items-center rounded-full text-ink-800 transition hover:bg-ink-100" aria-label="{{ __('shop.cart') }} ({{ $count }})">
        <x-icon name="cart" class="size-[1.35rem]" />
        @if ($count)
            <span class="absolute right-0.5 top-0.5 grid min-w-[1.15rem] place-items-center rounded-full bg-ember-500 px-1 text-[0.65rem] font-bold leading-[1.15rem] text-white tabular-nums">{{ $count }}</span>
        @endif
    </a>
    @if ($toast)
        <div wire:key="toast-{{ $count }}" x-data="{ show: true }" x-init="setTimeout(() => { show = false; $wire.set('toast', null, false) }, 3200)" x-show="show" x-transition.opacity.duration.300ms
             class="fixed inset-x-4 bottom-24 z-50 mx-auto flex max-w-sm items-center gap-3 rounded-2xl bg-ink-950 px-4 py-3 text-sm text-white shadow-[var(--shadow-pop)] sm:absolute sm:inset-x-auto sm:bottom-auto sm:right-0 sm:top-14 sm:w-80">
            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-moss-600"><x-icon name="check" class="size-4" /></span>
            <span class="line-clamp-2 flex-1">{{ $toast }}</span>
            <a href="{{ localized_url('cos') }}" class="shrink-0 font-semibold text-ember-300 hover:text-ember-200">{{ __('shop.cart') }}</a>
        </div>
    @endif
</div>
