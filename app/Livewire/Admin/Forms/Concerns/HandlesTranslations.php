<?php

namespace App\Livewire\Admin\Forms\Concerns;

use App\Services\HtmlSanitizer;
use Illuminate\Database\Eloquent\Model;

/** Helpers shared by admin forms that edit spatie/laravel-translatable models. */
trait HandlesTranslations
{
    /** Model translations as ['ro' => '', 'ru' => ''] (all locales present for wire:model). */
    protected function translations(?Model $model, string $field): array
    {
        $values = $model ? $model->getTranslations($field) : [];

        return collect(config('shop.locales'))->mapWithKeys(fn ($l) => [$l => (string) ($values[$l] ?? '')])->all();
    }

    /** Drops empty locales (so the Romanian fallback applies) and trims plain text. */
    protected function plain(array $values): array
    {
        return array_filter(array_map(fn ($v) => trim(strip_tags((string) $v)), $values), fn ($v) => $v !== '');
    }

    protected function rich(array $values): array
    {
        return app(HtmlSanitizer::class)->cleanTranslations($values);
    }

    /** Validation rules for a translatable field: Romanian required or optional, others optional. */
    protected static function trRules(string $field, bool $required = false, int $max = 255): array
    {
        $rules = [];
        foreach (config('shop.locales') as $l) {
            $rules["{$field}.{$l}"] = [($required && $l === config('shop.default_locale')) ? 'required' : 'nullable', 'string', "max:{$max}"];
        }

        return $rules;
    }

    protected static function seoRules(): array
    {
        return [
            ...self::trRules('seo_title', false, 120),
            ...self::trRules('seo_description', false, 320),
            'seo_noindex' => ['boolean'],
        ];
    }

    protected function seoAttributes(): array
    {
        return [
            'seo_title' => $this->plain($this->seo_title) ?: null,
            'seo_description' => $this->plain($this->seo_description) ?: null,
            'seo_noindex' => (bool) $this->seo_noindex,
        ];
    }
}
