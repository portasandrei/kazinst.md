<?php

namespace App\Contracts;

/** Translates shop content from the default locale (Romanian) into another locale. */
interface Translator
{
    /** Kind of text: a short label (category, filter value), a product name, or rich HTML. */
    public const LABEL = 'label';

    public const NAME = 'name';

    public const HTML = 'html';

    /** Engine id stored with every machine translation ("glossary", "openai"). */
    public function engine(): string;

    public function supports(string $kind): bool;

    /**
     * @param  array<array-key, string>  $texts  key => Romanian text
     * @return array<array-key, string> key => translation; keys the engine could not translate are omitted
     */
    public function translate(array $texts, string $kind, string $locale = 'ru'): array;
}
