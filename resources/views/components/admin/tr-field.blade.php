@props([
    'label',
    'model',               // e.g. "form.name" → binds form.name.ro / form.name.ru
    'type' => 'text',      // text | textarea | rich
    'rows' => 3,
    'hint' => null,
    'max' => null,         // shows a live character counter
    'live' => false,
])
@php($id = str_replace('.', '-', $model))
<div {{ $attributes->class('min-w-0') }}>
    <div class="mb-1.5 flex items-center justify-between gap-3">
        <label class="label mb-0" :for="'{{ $id }}-' + $store.lang.current">{{ $label }}
            <span class="ml-1 rounded bg-ink-100 px-1 text-[0.65rem] font-semibold uppercase text-ink-500" x-text="$store.lang.current"></span>
        </label>
        @if ($max)
            @foreach (config('shop.locales') as $l)
                <span x-show="$store.lang.current === '{{ $l }}'" class="text-xs tabular-nums"
                      x-data :class="($wire.get('{{ $model }}.{{ $l }}') || '').length > {{ $max }} ? 'text-rust-600 font-semibold' : 'text-ink-400'"
                      x-text="($wire.get('{{ $model }}.{{ $l }}') || '').length + ' / {{ $max }}'"></span>
            @endforeach
        @endif
    </div>
    @foreach (config('shop.locales') as $l)
        <div x-show="$store.lang.current === '{{ $l }}'" @if (! $loop->first) x-cloak @endif wire:key="{{ $id }}-{{ $l }}">
            @if ($type === 'rich')
                <x-admin.rich-editor :model="$model.'.'.$l" :id="$id.'-'.$l" />
            @elseif ($type === 'textarea')
                <textarea id="{{ $id }}-{{ $l }}" rows="{{ $rows }}" class="field" @if ($live) wire:model.live.debounce.400ms="{{ $model }}.{{ $l }}" @else wire:model="{{ $model }}.{{ $l }}" @endif></textarea>
            @else
                <input id="{{ $id }}-{{ $l }}" type="text" class="field" @if ($live) wire:model.live.debounce.400ms="{{ $model }}.{{ $l }}" @else wire:model="{{ $model }}.{{ $l }}" @endif>
            @endif
        </div>
    @endforeach
    @if ($hint)<p class="mt-1 text-xs text-ink-500">{{ $hint }}</p>@endif
    @foreach (config('shop.locales') as $l)
        @error($model.'.'.$l)<p class="mt-1 text-xs text-rust-600">{{ strtoupper($l) }}: {{ $message }}</p>@enderror
    @endforeach
</div>
