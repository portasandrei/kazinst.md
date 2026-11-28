<?php

namespace App\Models\Concerns;

use Spatie\Translatable\HasTranslations as SpatieHasTranslations;

/**
 * spatie/laravel-translatable with one change: an empty value (null, '' or a map whose
 * locales are all empty) is stored as SQL NULL instead of {"ro":null}, so queries like
 * whereNull('seo_description') find missing content reliably.
 */
trait HasTranslations
{
    use SpatieHasTranslations {
        setAttribute as protected setTranslatableAttribute;
    }

    public function setAttribute($key, $value)
    {
        if ($this->isTranslatableAttribute($key)) {
            if (is_array($value)) {
                $value = array_filter($value, fn ($v) => $v !== null && $v !== '');
            }
            if ($value === null || $value === '' || $value === []) {
                $this->attributes[$key] = null;

                return $this;
            }
        }

        return $this->setTranslatableAttribute($key, $value);
    }
}
