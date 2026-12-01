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

    /**
     * Stores an image cropped from the centre to the given proportions (e.g. 1200:696 for the home slider)
     * and scaled down to at most $maxWidth, as WebP. Any upload then fits its frame exactly.
     *
     * @return string path relative to the media root
     */
    public function storeCropped(UploadedFile $file, int $ratioW, int $ratioH, int $maxWidth = 2400, string $nameHint = ''): string
    {
        $src = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $src) {
            return $this->store($file, $nameHint); // not decodable by GD: keep the original
        }
        $src = $this->orient($src, $file);
        [$w, $h] = [imagesx($src), imagesy($src)];

        // Largest centred area with the target proportions.
        if ($w * $ratioH > $h * $ratioW) {
            $cw = (int) round($h * $ratioW / $ratioH);
            $ch = $h;
        } else {
            $cw = $w;
            $ch = (int) round($w * $ratioH / $ratioW);
        }
        $x = (int) floor(($w - $cw) / 2);
        $y = (int) floor(($h - $ch) / 2);
        $tw = min($cw, $maxWidth);
        $th = (int) round($tw * $ratioH / $ratioW);

        $out = imagecreatetruecolor($tw, $th);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagecopyresampled($out, $src, 0, 0, $x, $y, $tw, $th, $cw, $ch);

        $base = Str::slug(Str::limit($nameHint ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 60, '')) ?: 'imagine';
        $dir = 'uploads/'.now()->format('Y/m');
        $name = $base.'-'.Str::lower(Str::random(6)).'.webp';
        $target = storage_path('app/public/media/'.$dir);
        if (! is_dir($target)) {
            mkdir($target, 0755, true);
        }
        imagewebp($out, $target.'/'.$name, 85);

        return $dir.'/'.$name;
    }

    /** Phone photos: apply the EXIF rotation (only when PHP has the exif extension). */
    private function orient(\GdImage $img, UploadedFile $file): \GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array(strtolower((string) $file->guessExtension()), ['jpg', 'jpeg'], true)) {
            return $img;
        }
        $angle = match ((int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1)) {
            3 => 180, 6 => -90, 8 => 90, default => 0,
        };

        return $angle ? imagerotate($img, $angle, 0) : $img;
    }
}
