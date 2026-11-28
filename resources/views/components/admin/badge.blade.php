@props(['tone' => 'ink'])
@php
    $tones = [
        'ink' => 'bg-ink-100 text-ink-700',
        'ember' => 'bg-ember-100 text-ember-800',
        'moss' => 'bg-moss-100 text-moss-700',
        'amber' => 'bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-600/20',
        'rust' => 'bg-rust-50 text-rust-600',
        'frost' => 'bg-frost-100 text-frost-700',
    ];
@endphp
<span {{ $attributes->class(['chip', $tones[$tone] ?? $tones['ink']]) }}>{{ $slot }}</span>
