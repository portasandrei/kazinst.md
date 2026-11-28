<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Page extends Model
{
    use HasTranslations;

    public array $translatable = ['title', 'excerpt', 'content', 'seo_title', 'seo_description'];

    protected $guarded = ['id'];

    protected $casts = ['is_home' => 'boolean', 'show_in_menu' => 'boolean', 'seo_noindex' => 'boolean'];

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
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
        return $this->ownTranslation('seo_description') ?: str(strip_tags((string) ($this->ownTranslation('excerpt') ?: $this->ownTranslation('content'))))->squish()->limit(158)->toString();
    }
}
