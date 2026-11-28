<div style="padding-left: {{ $depth * 1.25 }}rem" class="flex items-center gap-2 rounded-lg px-2 py-1 hover:bg-ink-50" wire:key="cat-{{ $cat->id }}">
    <input type="checkbox" id="cat-{{ $cat->id }}" value="{{ $cat->id }}" wire:model.live="form.categories" class="size-4 rounded border-ink-300 text-ember-500 focus:ring-ember-500">
    <label for="cat-{{ $cat->id }}" class="flex-1 text-sm">{{ $cat->getTranslation('name', 'ro') }}</label>
    @if (in_array($cat->id, $form->categories))
        <button type="button" wire:click="$set('form.primary_category_id', {{ $cat->id }})" title="{{ __('Primary category') }}"
                @class(['grid size-6 place-items-center rounded', 'text-ember-500' => $form->primary_category_id === $cat->id, 'text-ink-300 hover:text-ink-500' => $form->primary_category_id !== $cat->id])>
            <x-icon name="star" class="size-4" />
        </button>
    @endif
</div>
@foreach ($tree[$cat->id] ?? [] as $child)
    @include('livewire.admin.products.partials.category-node', ['cat' => $child, 'tree' => $tree, 'depth' => $depth + 1])
@endforeach
