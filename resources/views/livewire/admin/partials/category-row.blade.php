<div class="group flex items-center gap-1" style="padding-left: {{ $depth * 1.1 }}rem" wire:key="cr-{{ $c->id }}">
    <button type="button" wire:click="edit({{ $c->id }})" @class(['flex flex-1 items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-sm transition',
        'bg-ember-50 font-semibold text-ember-800' => $editing === $c->id, 'hover:bg-ink-50' => $editing !== $c->id, 'text-ink-400' => ! $c->is_visible])>
        @if ($depth)<span class="text-ink-300">└</span>@endif
        <span class="flex-1 truncate">{{ $c->getTranslation('name', 'ro') }}</span>
        @if (! $c->seo_description)<span class="size-1.5 rounded-full bg-amber-600" title="{{ __('No meta description') }}"></span>@endif
        <span class="text-xs tabular-nums text-ink-400">{{ $counts[$c->id] ?? 0 }}</span>
    </button>
    <button type="button" wire:click="create({{ $c->id }})" class="grid size-7 place-items-center rounded text-ink-300 opacity-0 hover:bg-ink-100 hover:text-ink-700 group-hover:opacity-100" title="{{ __('Subcategory') }}"><x-icon name="plus" class="size-3.5" /></button>
</div>
@foreach ($tree[$c->id] ?? [] as $child)
    @include('livewire.admin.partials.category-row', ['c' => $child, 'depth' => $depth + 1])
@endforeach
