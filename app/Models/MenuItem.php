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

    public const LOCATIONS = ['main' => 'Meniu principal', 'footer' => 'Subsol (footer)'];

    protected static function booted(): void
    {
        static::saved(fn ($m) => Cache::forget("menu:{$m->location}"));
        static::deleted(fn ($m) => Cache::forget("menu:{$m->location}"));
    }

    public static function for(string $location): Collection
    {
        return self::hydrate(Cache::rememberForever("menu:{$location}",
            fn () => self::where('location', $location)->orderBy('sort')->get()->map->getAttributes()->all()));
    }

    public function href(): string
    {
        return str_starts_with($this->url, 'http') ? $this->url : localized_url(ltrim($this->url, '/'));
    }
}
