<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attribute extends Model
{
    use HasTranslations;

    public array $translatable = ['name'];

    protected $guarded = ['id'];

    protected $casts = ['is_filterable' => 'boolean'];

    public function values(): HasMany
    {
        return $this->hasMany(AttributeValue::class)->orderBy('slug');
    }
}
