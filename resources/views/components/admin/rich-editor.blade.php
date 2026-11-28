@props(['model', 'id'])
{{-- Trix editor bound to a Livewire property. HTML is sanitised server-side on save. --}}
<div wire:ignore x-data="{
        value: $wire.entangle('{{ $model }}'),
        init() {
            const editor = this.$refs.trix;
            editor.addEventListener('trix-initialize', () => editor.editor.loadHTML(this.value || ''), { once: true });
            editor.addEventListener('trix-change', () => { this.value = editor.value });
        }
    }">
    <input id="{{ $id }}-input" type="hidden">
    <trix-editor x-ref="trix" id="{{ $id }}" input="{{ $id }}-input" class="trix-content"></trix-editor>
</div>
