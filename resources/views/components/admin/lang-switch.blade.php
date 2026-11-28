{{-- Switches every translatable field on the screen at once (Alpine store "lang"). --}}
<div class="inline-flex rounded-lg bg-ink-100 p-0.5 text-xs font-semibold" role="tablist" aria-label="{{ __('Content language') }}">
    @foreach (config('shop.locale_names') as $code => $name)
        <button type="button" role="tab" @click="$store.lang.current = '{{ $code }}'"
                :class="$store.lang.current === '{{ $code }}' ? 'bg-white text-ink-950 shadow-sm' : 'text-ink-500 hover:text-ink-800'"
                class="rounded-md px-2.5 py-1 uppercase transition">{{ $code }}</button>
    @endforeach
</div>
