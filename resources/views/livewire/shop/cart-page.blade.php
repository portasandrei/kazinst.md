<div>
    @if ($placed)
        <div class="mx-auto max-w-xl rounded-3xl bg-white p-10 text-center ring-1 ring-ink-200/70">
            <span class="mx-auto grid size-14 place-items-center rounded-full bg-moss-100 text-moss-700"><x-icon name="check" class="size-7" /></span>
            <h2 class="mt-5 text-2xl font-semibold">{{ __('shop.order_placed', ['number' => $placed]) }}</h2>
            <p class="mt-2 text-ink-600">{{ __('shop.order_placed_sub') }}</p>
            @if ($placedEmail)<p class="mt-2 text-sm text-ink-500">{{ __('shop.order_placed_email', ['email' => $placedEmail]) }}</p>@endif
            <a href="{{ localized_url('') }}" class="btn-primary mt-7">{{ __('shop.continue_shopping') }}</a>
        </div>
    @elseif ($lines->isEmpty())
        <div class="rounded-3xl bg-white p-10 text-center ring-1 ring-ink-200/70">
            <x-icon name="cart" class="mx-auto size-10 text-ink-300" />
            <p class="mt-4 text-ink-600">{{ __('shop.cart_empty') }}</p>
            <a href="{{ localized_url('') }}" class="btn-primary mt-6">{{ __('shop.continue_shopping') }}</a>
        </div>
    @else
        <div class="grid gap-8 lg:grid-cols-[1fr_26rem]">
            <ul class="divide-y divide-ink-100 self-start overflow-hidden rounded-3xl bg-white ring-1 ring-ink-200/70">
                @foreach ($lines as $line)
                    @php($p = $line['product'])
                    <li class="flex gap-4 p-4 sm:items-center" wire:key="line-{{ $p->id }}">
                        <a href="{{ $p->url() }}" class="size-20 shrink-0 overflow-hidden rounded-xl bg-ink-50">
                            <img src="{{ $p->imageUrl(160) }}" alt="" width="80" height="80" class="size-full object-contain p-1 mix-blend-multiply">
                        </a>
                        <div class="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                            <div class="min-w-0 flex-1">
                                <a href="{{ $p->url() }}" class="line-clamp-2 text-sm font-medium hover:text-ember-700">{{ $p->name }}</a>
                                <p class="mt-0.5 text-xs text-ink-500 tabular-nums">{{ format_price($p->price) }} × {{ $line['qty'] }}</p>
                            </div>
                            <div class="flex items-center gap-3 sm:gap-4">
                                <div class="flex h-10 shrink-0 items-center rounded-full ring-1 ring-ink-200 sm:h-9">
                                    <button type="button" wire:click="setQty({{ $p->id }}, {{ $line['qty'] - 1 }})" class="grid size-9 place-items-center text-ink-600" aria-label="−"><x-icon name="minus" class="size-3.5" /></button>
                                    <span class="w-7 text-center text-sm font-semibold tabular-nums">{{ $line['qty'] }}</span>
                                    <button type="button" wire:click="setQty({{ $p->id }}, {{ $line['qty'] + 1 }})" class="grid size-9 place-items-center text-ink-600" aria-label="+"><x-icon name="plus" class="size-3.5" /></button>
                                </div>
                                <span class="ml-auto whitespace-nowrap text-right font-semibold tabular-nums sm:w-28">{{ format_price($line['total']) }}</span>
                                <button type="button" wire:click="remove({{ $p->id }})" class="-mr-2 grid size-10 shrink-0 place-items-center sm:mr-0 sm:size-9 rounded-full text-ink-400 hover:bg-rust-50 hover:text-rust-600" aria-label="{{ __('shop.remove') }}"><x-icon name="trash" class="size-4" /></button>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <form wire:submit="placeOrder" class="self-start rounded-3xl bg-white p-6 ring-1 ring-ink-200/70 lg:sticky lg:top-32">
                <div class="flex items-baseline justify-between border-b border-ink-100 pb-4">
                    <span class="font-medium text-ink-600">{{ __('shop.total') }}</span>
                    <span class="text-2xl font-bold tabular-nums">{{ format_price($total) }}</span>
                </div>
                <h2 class="mt-5 text-lg font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">{{ __('shop.checkout') }}</h2>
                <p class="mt-1 text-sm text-ink-500">{{ __('shop.checkout_sub') }}</p>
                <div class="mt-4 space-y-3">
                    <div><label class="label" for="c-name">{{ __('shop.name') }} <span class="text-ember-600" aria-hidden="true">*</span></label><input id="c-name" wire:model="name" class="field" autocomplete="name" required>@error('name')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="c-phone">{{ __('shop.phone') }} <span class="text-ember-600" aria-hidden="true">*</span></label><input id="c-phone" type="tel" wire:model="phone" class="field" autocomplete="tel" placeholder="+373 …" required>@error('phone')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="c-email">Email <span class="font-normal text-ink-500">({{ __('shop.optional') }})</span></label><input id="c-email" type="email" wire:model="email" class="field" autocomplete="email" maxlength="190" aria-describedby="c-email-help"><p id="c-email-help" class="mt-1 text-xs text-ink-500">{{ __('shop.order_email_help') }}</p>@error('email')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror</div>
                    <fieldset>
                        <legend class="label">{{ __('shop.delivery') }}</legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (['pickup', 'courier'] as $d)
                                <label class="flex cursor-pointer items-center gap-2 rounded-xl px-3 py-2.5 text-sm ring-1 transition has-[:checked]:bg-ember-50 has-[:checked]:ring-ember-400 ring-ink-200">
                                    <input type="radio" wire:model.live="delivery" value="{{ $d }}" class="text-ember-500 focus:ring-ember-500"> {{ __('shop.'.$d) }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    @if ($delivery === 'courier')
                        <div><label class="label" for="c-city">{{ __('shop.city') }}</label><input id="c-city" wire:model="city" class="field" autocomplete="address-level2"></div>
                        <div><label class="label" for="c-addr">{{ __('shop.address') }}</label><input id="c-addr" wire:model="address" class="field" autocomplete="street-address">@error('address')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror</div>
                    @endif
                    <div><label class="label" for="c-note">{{ __('shop.note') }}</label><textarea id="c-note" wire:model="note" rows="2" class="field"></textarea></div>
                </div>
                <button type="submit" class="btn-primary mt-5 h-12 w-full" wire:loading.attr="disabled">{{ __('shop.place_order') }}</button>
            </form>
        </div>
    @endif
</div>
