<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Page extends Model
{
    use HasTranslations;

    /** A static page, or an article listed on /blog. */
    public const TYPE_PAGE = 'page';

    public const TYPE_POST = 'post';

    public const TYPES = [self::TYPE_PAGE => 'Page', self::TYPE_POST => 'Article (blog)'];

    public array $translatable = ['title', 'excerpt', 'content', 'seo_title', 'seo_description'];

    protected $guarded = ['id'];

    protected $attributes = ['type' => self::TYPE_PAGE];

    protected $casts = ['is_home' => 'boolean', 'show_in_menu' => 'boolean', 'seo_noindex' => 'boolean', 'published_at' => 'datetime', 'seo_generated' => 'array'];

    /** Type labels in the admin language. */
    public static function types(): array
    {
        return array_map(fn (string $label) => __($label), self::TYPES);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** Published blog articles, newest first. */
    public function scopePosts(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_POST)->where('status', 'published')
            ->orderByRaw('coalesce(published_at, created_at) desc')->orderByDesc('id');
    }

    public function isPost(): bool
    {
        return $this->type === self::TYPE_POST;
    }

    /** Publication date shown on articles. */
    public function date(): ?Carbon
    {
        return $this->published_at ?? $this->created_at;
    }

    /** Cover image URL: the page image, else the first image of the content. */
    public function coverUrl(int $width = 640): ?string
    {
        if ($this->image) {
            return media_url($this->image, $width);
        }
        preg_match('~<img[^>]+src="([^"]+)"~i', (string) $this->getTranslation('content', config('shop.default_locale'), false), $m);

        return isset($m[1]) ? site_path($m[1]) : null;
    }

    public function url(?string $locale = null): string
    {
        return localized_url($this->is_home ? '' : $this->slug, $locale);
    }

    public function metaTitle(): string
    {
        return $this->ownTranslation('seo_title') ?: $this->title.' | '.setting('site_name', 'Kazinst');
    }

    public function metaDescription(): string
    {
        // Own-locale text only, so Russian pages never get a Romanian meta description.
        return $this->ownTranslation('seo_description') ?: $this->plain($this->ownTranslation('excerpt') ?: $this->ownTranslation('content'), 158);
    }

    /** Excerpt, or the beginning of the content, as plain text (falls back to Romanian). */
    public function summary(int $length = 160): string
    {
        if ($this->excerpt) {
            return $this->plain($this->excerpt, $length);
        }
        // Articles often open with their own title as a heading; skip it.
        $text = $this->plain($this->content, $length + 200);
        $title = (string) $this->title;
        if ($title !== '' && mb_stripos($text, $title) === 0) {
            $text = ltrim(mb_substr($text, mb_strlen($title)), ' .:-–');
        }

        return str($text)->limit($length)->toString();
    }

    private function plain(?string $html, int $length): string
    {
        return str(strip_tags(str_replace('<', ' <', (string) $html)))->squish()->limit($length)->toString();
    }
}
