<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/** Stores uploaded images under storage/app/public/media (same root as the imported WordPress uploads). */
final class MediaStorage
{
    public const RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=6000,max_height=6000'];

    /** @return string path relative to the media root, e.g. "uploads/2026/11/centrala-ab12cd.webp" */
    public function store(UploadedFile $file, string $nameHint = ''): string
    {
        $base = Str::slug(Str::limit($nameHint ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 60, '')) ?: 'imagine';
        $ext = strtolower($file->guessExtension() ?: 'jpg');
        $dir = 'uploads/'.now()->format('Y/m');
        $name = $base.'-'.Str::lower(Str::random(6)).'.'.$ext;
        $file->storeAs('media/'.$dir, $name, 'public');

        return $dir.'/'.$name;
    }
}
