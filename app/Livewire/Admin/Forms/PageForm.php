<?php

namespace App\Livewire\Admin\Forms;

use App\Livewire\Admin\Forms\Concerns\HandlesTranslations;
use App\Models\Page;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Form;

class PageForm extends Form
{
    use HandlesTranslations;

    /** Slugs reserved by storefront routes. */
    private const RESERVED = ['admin', 'categorie', 'produs', 'cautare', 'cos', 'categorii', 'ru', 'ro', 'thumbs', 'storage', 'livewire', 'sitemap', 'up'];

    public ?Page $page = null;

    public array $title = [];

    public array $excerpt = [];

    public array $content = [];

    public array $seo_title = [];

    public array $seo_description = [];

    public bool $seo_noindex = false;

    public string $slug = '';

    public string $status = 'published';

    public ?string $image = null;

    public function setPage(?Page $page): void
    {
        $this->page = $page;
        foreach (['title', 'excerpt', 'content', 'seo_title', 'seo_description'] as $f) {
            $this->{$f} = $this->translations($page, $f);
        }
        $this->slug = (string) $page?->slug;
        $this->status = $page?->status ?? 'published';
        $this->seo_noindex = (bool) $page?->seo_noindex;
        $this->image = $page?->image;
    }

    protected function rules(): array
    {
        return [
            ...self::trRules('title', true, 190),
            ...self::trRules('excerpt', false, 1000),
            ...self::trRules('content', false, 300000),
            ...self::seoRules(),
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::notIn(self::RESERVED),
                Rule::unique('pages', 'slug')->ignore($this->page?->id)],
            'status' => ['required', Rule::in(['published', 'draft'])],
        ];
    }

    public function save(User $user): Page
    {
        if (! $this->slug) {
            $this->slug = Str::slug($this->title['ro'] ?? '');
        }
        $this->validate();
        $page = $this->page ?? new Page;
        $page->fill([
            'title' => $this->plain($this->title),
            'excerpt' => $this->plain($this->excerpt) ?: null,
            'content' => $this->rich($this->content) ?: null,
            'slug' => $page->is_home ? $page->slug : $this->slug,
            'status' => $page->is_home ? 'published' : $this->status,
            'image' => $this->image,
            'updated_by' => $user->id,
            ...$this->seoAttributes(),
        ])->save();
        Cache::forget('sitemap.xml');
        Cache::forget('home:ro');
        Cache::forget('home:ru');
        $this->page = $page;

        return $page;
    }
}
