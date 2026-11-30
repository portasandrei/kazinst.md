@props(['links' => null, 'variant' => 'light', 'labels' => true])
{{--
    Round brand-coloured buttons: WhatsApp / Viber / Telegram (default) or any label => [url, icon, colour] list.
    variant: light (white background), dark (on dark cards / footer). labels: show the name next to the icon.
--}}
@php($links ??= messenger_links())
@if ($links)
    <div {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }}>
        @foreach ($links as $label => [$url, $icon, $color])
            <a href="{{ $url }}" target="_blank" rel="noopener"
               @class([
                   'inline-flex min-h-11 items-center justify-center gap-2 rounded-full text-sm font-semibold transition',
                   'px-3.5' => $labels,
                   'size-11' => ! $labels,
                   'bg-white text-ink-900 ring-1 ring-ink-200 hover:ring-ink-400' => $variant === 'light',
                   'bg-white/10 text-white hover:bg-white/20' => $variant === 'dark',
                   'hover:bg-ink-100' => $variant === 'plain',
               ])
               aria-label="{{ $label }}" title="{{ $label }}">
                <span class="grid size-7 shrink-0 place-items-center rounded-full text-white" style="background: {{ $color }}"><x-icon :name="$icon" class="size-4" /></span>
                @if ($labels)<span>{{ $label }}</span>@endif
            </a>
        @endforeach
    </div>
@endif
