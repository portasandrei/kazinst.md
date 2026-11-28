<div class="flex items-center gap-3">
    <div class="flex h-12 items-center rounded-full bg-white ring-1 ring-ink-200">
        <button type="button" wire:click="$set('qty', {{ max(1, $qty - 1) }})" class="grid size-12 place-items-center text-ink-600 hover:text-ink-950" aria-label="−"><x-icon name="minus" class="size-4" /></button>
        <input type="number" min="1" max="999" wire:model.blur="qty" aria-label="{{ __('shop.qty') }}"
               class="w-10 border-0 bg-transparent p-0 text-center font-semibold tabular-nums focus:ring-0 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none">
        <button type="button" wire:click="$set('qty', {{ $qty + 1 }})" class="grid size-12 place-items-center text-ink-600 hover:text-ink-950" aria-label="+"><x-icon name="plus" class="size-4" /></button>
    </div>
    <button type="button" wire:click="add" wire:loading.attr="disabled" class="btn-primary h-12 flex-1 px-7 text-[0.95rem] sm:flex-none">
        @if ($added)
            <x-icon name="check" class="size-5" /> {{ __('shop.added') }}
        @else
            <x-icon name="cart" class="size-5" /> {{ __('shop.add_to_cart') }}
        @endif
    </button>
</div>
