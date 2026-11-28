<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class MenuItem extends Model
{
    use HasTranslations;

    public array $translatable = ['label'];

    protected $guarded = ['id'];

    public const LOCATIONS = ['main' => 'Main menu', 'footer' => 'Footer'];

    /** Location labels in the admin language. */
    public static function locations(): array
    {
        return array_map(fn (string $label) => __($label), self::LOCATIONS);
    }

    /** Sub-items, set by tree(). */
    public Collection $children;

    protected static function booted(): void
    {
        static::saved(fn ($m) => Cache::forget("menu:{$m->location}"));
        static::deleted(fn ($m) => Cache::forget("menu:{$m->location}"));
    }

    /** All items of a location, flat, in display order. */
    public static function for(string $location): Collection
    {
        return self::hydrate(Cache::rememberForever("menu:{$location}",
            fn () => self::where('location', $location)->orderBy('sort')->get()->map->getAttributes()->all()));
    }

    /** Top-level items of a location, each with its sub-items in ->children. */
    public static function tree(string $location): Collection
    {
        $items = self::for($location);
        $byParent = $items->groupBy(fn (self $m) => (int) $m->parent_id);

        return $items->whereNull('parent_id')->values()->each(fn (self $m) => $m->children = $byParent->get($m->id, collect())->values());
    }

    public function href(): string
    {
        return str_starts_with($this->url, 'http') ? $this->url : localized_url(ltrim($this->url, '/'));
    }

    /** True when the item (or one of its sub-items) points to the current page. */
    public function isActive(): bool
    {
        $current = rtrim(url()->current(), '/');

        return rtrim($this->href(), '/') === $current
            || ($this->children ?? collect())->contains(fn (self $c) => rtrim($c->href(), '/') === $current);
    }
}
