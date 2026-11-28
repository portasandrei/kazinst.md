<?php

namespace App\Livewire\Admin;

use App\Models\Attribute;
use App\Models\AttributeValue;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;

#[Title('Attributes')]
class Attributes extends AdminComponent
{
    protected string $ability = 'attributes';

    public ?int $selectedId = null;

    public array $attrName = ['ro' => '', 'ru' => ''];

    public bool $isFilterable = true;

    public array $newValue = ['ro' => '', 'ru' => ''];

    /** Inline edits: [value_id => ['ro' => .., 'ru' => ..]] */
    public array $values = [];

    public function select(int $id): void
    {
        $attr = Attribute::with('values')->findOrFail($id);
        $this->selectedId = $id;
        $this->attrName = array_merge(['ro' => '', 'ru' => ''], $attr->getTranslations('name'));
        $this->isFilterable = $attr->is_filterable;
        $this->values = $attr->values->mapWithKeys(fn ($v) => [$v->id => array_merge(['ro' => '', 'ru' => ''], $v->getTranslations('value'))])->all();
    }

    public function createAttribute(): void
    {
        $this->validate(['attrName.ro' => 'required|string|max:120']);
        $slug = Str::slug($this->attrName['ro'], '_');
        $attr = Attribute::create(['slug' => Attribute::where('slug', $slug)->exists() ? $slug.'_'.Str::random(3) : $slug,
            'name' => array_filter($this->attrName), 'is_filterable' => $this->isFilterable]);
        $this->select($attr->id);
        $this->toast(__('Attribute created.'));
    }

    public function saveAttribute(): void
    {
        $this->validate(['attrName.ro' => 'required|string|max:120', 'attrName.ru' => 'nullable|string|max:120', 'values.*.ro' => 'required|string|max:190', 'values.*.ru' => 'nullable|string|max:190']);
        $attr = Attribute::findOrFail($this->selectedId);
        $attr->update(['name' => array_filter($this->attrName), 'is_filterable' => $this->isFilterable]);
        foreach ($this->values as $id => $tr) {
            AttributeValue::where('attribute_id', $attr->id)->whereKey($id)->first()?->update(['value' => array_filter(array_map('trim', $tr))]);
        }
        $this->toast(__('Attribute saved.'));
    }

    public function addValue(): void
    {
        $this->validate([
            'newValue.ro' => ['required', 'string', 'max:190', Rule::unique('attribute_values', 'slug')->where('attribute_id', $this->selectedId)->where(fn ($q) => $q->where('slug', Str::slug($this->newValue['ro'] ?? '')))],
        ]);
        AttributeValue::create(['attribute_id' => $this->selectedId, 'slug' => Str::slug($this->newValue['ro']), 'value' => array_filter($this->newValue)]);
        $this->newValue = ['ro' => '', 'ru' => ''];
        $this->select($this->selectedId);
    }

    public function deleteValue(int $id): void
    {
        AttributeValue::where('attribute_id', $this->selectedId)->whereKey($id)->delete();
        $this->select($this->selectedId);
    }

    public function render()
    {
        return view('livewire.admin.attributes', ['attributeList' => Attribute::withCount('values')->orderBy('sort')->get()]);
    }
}
