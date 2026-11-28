@props(['column' => null, 'sortBy' => '', 'sortDir' => 'asc', 'align' => 'left'])
<th {{ $attributes->class(['adm-th', 'text-right' => $align === 'right']) }} @if ($column) aria-sort="{{ $sortBy === $column ? ($sortDir === 'asc' ? 'ascending' : 'descending') : 'none' }}" @endif>
    @if ($column)
        <button type="button" wire:click="sort('{{ $column }}')" class="inline-flex items-center gap-1 uppercase hover:text-ink-900">
            {{ $slot }}
            <x-icon name="chevron-down" @class(['size-3 transition', 'opacity-0' => $sortBy !== $column, 'rotate-180' => $sortBy === $column && $sortDir === 'asc'])/>
        </button>
    @else
        {{ $slot }}
    @endif
</th>
