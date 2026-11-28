<?php

namespace App\Livewire\Admin\Forms;

use App\Livewire\Admin\Forms\Concerns\HandlesTranslations;
use App\Models\Category;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Form;

class CategoryForm extends Form
{
    use HandlesTranslations;

    public ?Category $category = null;

    public array $name = [];

    public array $description = [];

    public array $seo_title = [];

    public array $seo_description = [];

    public bool $seo_noindex = false;

    public string $slug = '';

    public ?int $parent_id = null;

    public int $sort = 0;

    public bool $is_visible = true;

    public ?string $image = null;

    public function setCategory(?Category $category): void
    {
        $this->category = $category;
        foreach (['name', 'description', 'seo_title', 'seo_description'] as $f) {
            $this->{$f} = $this->translations($category, $f);
        }
        $this->slug = (string) $category?->slug;
        $this->parent_id = $category?->parent_id;
        $this->sort = (int) $category?->sort;
        $this->is_visible = $category?->is_visible ?? true;
        $this->image = $category?->image;
    }

    protected function rules(): array
    {
        $id = $this->category?->id;

        return [
            ...self::trRules('name', true, 120),
            ...self::trRules('description', false, 50000),
            ...self::seoRules(),
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('categories', 'slug')->where('parent_id', $this->parent_id)->ignore($id)],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id', Rule::notIn(array_filter([$id, ...($this->category ? $this->category->descendantIds() : [])]))],
            'sort' => ['integer', 'min:-999', 'max:9999'],
            'is_visible' => ['boolean'],
        ];
    }

    public function save(): Category
    {
        if (! $this->slug) {
            $this->slug = Str::slug($this->name['ro'] ?? '');
        }
        $this->validate();
        $category = $this->category ?? new Category;
        $category->fill([
            'name' => $this->plain($this->name),
            'description' => $this->rich($this->description) ?: null,
            'slug' => $this->slug,
            'parent_id' => $this->parent_id ?: null,
            'sort' => $this->sort,
            'is_visible' => $this->is_visible,
            'image' => $this->image,
            'seo_title' => $this->plain($this->seo_title) ?: null,
            'seo_description' => $this->plain($this->seo_description) ?: null,
        ])->save();
        Cache::forget('sitemap.xml');
        $this->category = $category;

        return $category;
    }
}
