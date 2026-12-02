@props(['id'])
{{-- Password field with an eye button inside that shows or hides what was typed. Plain JS: also works on
     the sign-in pages, which load no Alpine. --}}
<div class="relative">
    <input id="{{ $id }}" type="password" {{ $attributes->class('field pr-11') }}>
    <button type="button" class="absolute inset-y-0 right-0 grid w-11 place-items-center rounded-r-xl text-ink-500 hover:text-ink-900 focus-visible:outline-2 focus-visible:outline-ember-500"
            aria-label="{{ __('Show password') }}" aria-controls="{{ $id }}" aria-pressed="false"
            data-show="{{ __('Show password') }}" data-hide="{{ __('Hide password') }}"
            onclick="const f=document.getElementById(this.getAttribute('aria-controls')),s=f.type==='password';f.type=s?'text':'password';this.setAttribute('aria-pressed',s);this.setAttribute('aria-label',s?this.dataset.hide:this.dataset.show);this.children[0].toggleAttribute('hidden',s);this.children[1].toggleAttribute('hidden',!s);f.focus()">
        <x-icon name="eye" class="size-5" />
        <x-icon name="eye-off" class="size-5" hidden />
    </button>
</div>
