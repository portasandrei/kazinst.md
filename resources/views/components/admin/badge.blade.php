@props(['tone' => 'ink', 'dot' => false])
@php
    $tones = [
        // Strong, clearly different colours (order statuses)
        'blue' => 'bg-sky-100 text-sky-800 ring-1 ring-inset ring-sky-600/25',
        'violet' => 'bg-violet-100 text-violet-800 ring-1 ring-inset ring-violet-600/25',
        'orange' => 'bg-amber-100 text-amber-800 ring-1 ring-inset ring-amber-600/30',
        'green' => 'bg-emerald-100 text-emerald-800 ring-1 ring-inset ring-emerald-600/25',
        'red' => 'bg-red-100 text-red-800 ring-1 ring-inset ring-red-600/25',

        'ink' => 'bg-ink-100 text-ink-700',
        'ember' => 'bg-ember-100 text-ember-800',
        'moss' => 'bg-moss-100 text-moss-700',
        'amber' => 'bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-600/20',
        'rust' => 'bg-rust-50 text-rust-600',
        'frost' => 'bg-frost-100 text-frost-700',
    ];
@endphp
<span {{ $attributes->class(['chip', $tones[$tone] ?? $tones['ink']]) }}>@if ($dot)<span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>@endif{{ $slot }}</span>
