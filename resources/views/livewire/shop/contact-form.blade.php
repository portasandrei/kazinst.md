<div class="rounded-[var(--radius-card)] bg-white p-6 ring-1 ring-ink-200/70 sm:p-8">
    @if ($sent)
        <div class="py-8 text-center" role="status">
            <span class="mx-auto grid size-14 place-items-center rounded-full bg-moss-100 text-moss-700"><x-icon name="check" class="size-7" /></span>
            <h2 class="mt-5 text-xl font-semibold text-ink-950">{{ __('shop.contact_sent_title') }}</h2>
            <p class="mx-auto mt-2 max-w-sm text-sm text-ink-600">{{ __('shop.contact_sent') }}</p>
            <button type="button" wire:click="again" class="btn-ghost mt-6">{{ __('shop.contact_again') }}</button>
        </div>
    @else
        <h2 id="contact-form-title" class="text-xl font-semibold text-ink-950">{{ __('shop.contact_form_title') }}</h2>
        <p class="mt-1.5 text-sm text-ink-600">{{ __('shop.contact_form_sub') }}</p>

        <form wire:submit="submit" class="mt-6 space-y-4" aria-labelledby="contact-form-title" novalidate>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="c-name">{{ __('shop.name') }} <span class="text-ember-600" aria-hidden="true">*</span></label>
                    <input id="c-name" wire:model="name" class="field" autocomplete="name" required maxlength="120" @error('name') aria-invalid="true" aria-describedby="c-name-err" @enderror>
                    @error('name')<p id="c-name-err" class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="c-email">Email <span class="text-ember-600" aria-hidden="true">*</span></label>
                    <input id="c-email" type="email" wire:model="email" class="field" autocomplete="email" required maxlength="190" @error('email') aria-invalid="true" aria-describedby="c-email-err" @enderror>
                    @error('email')<p id="c-email-err" class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="c-phone">{{ __('shop.phone') }} <span class="text-xs font-normal text-ink-400">({{ __('shop.optional') }})</span></label>
                    <input id="c-phone" type="tel" wire:model="phone" class="field" autocomplete="tel" placeholder="+373 …" maxlength="30" @error('phone') aria-invalid="true" aria-describedby="c-phone-err" @enderror>
                    @error('phone')<p id="c-phone-err" class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="c-subject">{{ __('shop.contact_subject') }} <span class="text-xs font-normal text-ink-400">({{ __('shop.optional') }})</span></label>
                    <input id="c-subject" wire:model="subject" class="field" maxlength="190">
                    @error('subject')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label class="label" for="c-message">{{ __('shop.contact_message') }} <span class="text-ember-600" aria-hidden="true">*</span></label>
                <textarea id="c-message" wire:model="message" rows="5" class="field" required maxlength="5000" @error('message') aria-invalid="true" aria-describedby="c-message-err" @enderror></textarea>
                @error('message')<p id="c-message-err" class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
            </div>

            {{-- Honeypot: invisible to people and screen readers; bots that fill every field are dropped. --}}
            <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
                <label for="c-website">Website</label>
                <input id="c-website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="flex flex-col-reverse gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-ink-500">{{ __('shop.contact_privacy') }}</p>
                <button type="submit" class="btn-primary h-12 shrink-0 px-8" wire:loading.attr="disabled" wire:target="submit">
                    <span wire:loading.remove wire:target="submit">{{ __('shop.contact_send') }}</span>
                    <span wire:loading wire:target="submit">{{ __('shop.sending') }}</span>
                </button>
            </div>
        </form>
    @endif
</div>
