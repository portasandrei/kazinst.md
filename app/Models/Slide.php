<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Home page header slider item, managed in Admin → Slider. */
class Slide extends Model
{
    /** Banner proportions (width:height): the home slider frame and the crop applied to uploads. */
    public const RATIO = [1200, 696];

    use HasTranslations;

    private const CACHE_KEY = 'slides:active';

    public array $translatable = ['title', 'subtitle', 'button_label', 'image_alt'];

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'sort' => 'integer'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort')->orderBy('id');
    }

    /** Active slides for the storefront. IDs are cached (models are not), so the query is a primary-key lookup. */
    public static function forHome(): Collection
    {
        $ids = Cache::rememberForever(self::CACHE_KEY, fn () => static::active()->pluck('id')->all());

        return static::query()->whereKey($ids)->get()->sortBy(fn ($s) => array_search($s->id, $ids, true))->values();
    }

    public function href(): ?string
    {
        if (! $this->link) {
            return null;
        }

        return str_starts_with($this->link, 'http') ? $this->link : localized_url($this->link);
    }
}
