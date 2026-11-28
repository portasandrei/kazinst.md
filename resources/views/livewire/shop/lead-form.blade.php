<div x-data="{ open: @entangle('open') }" x-show="open" x-cloak @keydown.escape.window="open = false"
     class="fixed inset-0 z-[55] flex items-end justify-center sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="lead-title">
    <div class="absolute inset-0 bg-ink-950/50" @click="open = false" x-show="open" x-transition.opacity></div>
    <div class="relative w-full max-w-md rounded-t-3xl bg-white p-6 shadow-[var(--shadow-pop)] sm:rounded-3xl sm:p-7" x-show="open"
         x-transition:enter="transition duration-300 ease-[var(--ease-out-quart)]" x-transition:enter-start="translate-y-6 opacity-0">
        <button type="button" @click="open = false" class="absolute right-4 top-4 grid size-9 place-items-center rounded-full text-ink-500 hover:bg-ink-100" aria-label="Close"><x-icon name="x" /></button>
        @if ($sent)
            <div class="py-6 text-center">
                <span class="mx-auto grid size-14 place-items-center rounded-full bg-moss-100 text-moss-700"><x-icon name="check" class="size-7" /></span>
                <p class="mt-5 font-semibold text-ink-950">{{ __('shop.lead_thanks') }}</p>
                <button type="button" @click="open = false" class="btn-dark mt-6">OK</button>
            </div>
        @else
            <h2 id="lead-title" class="pr-8 text-xl font-semibold text-ink-950">{{ __('shop.lead_title') }}</h2>
            <p class="mt-1.5 text-sm text-ink-600">{{ __('shop.lead_sub') }}</p>
            <form wire:submit="submit" class="mt-5 space-y-3">
                <div>
                    <label class="label" for="l-type">{{ __('shop.lead_type') }}</label>
                    <select id="l-type" wire:model="type" class="field">
                        @foreach (__('shop.lead_types') as $k => $label)
                            <option value="{{ $k }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="label" for="l-name">{{ __('shop.name') }}</label><input id="l-name" wire:model="name" class="field" autocomplete="name">@error('name')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="l-phone">{{ __('shop.phone') }}</label><input id="l-phone" type="tel" wire:model="phone" class="field" autocomplete="tel" placeholder="+373 …">@error('phone')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror</div>
                </div>
                <div><label class="label" for="l-msg">{{ __('shop.lead_message') }}</label><textarea id="l-msg" wire:model="message" rows="3" class="field"></textarea></div>
                <button type="submit" class="btn-primary h-12 w-full" wire:loading.attr="disabled">{{ __('shop.lead_send') }}</button>
            </form>
        @endif
    </div>
</div>
