<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;

/**
 * Generates resized WebP thumbnails on first request and writes them to public/thumbs,
 * so every later request is served directly by the web server as a static file.
 */
class ThumbnailController extends Controller
{
    public function __invoke(int $width, string $path)
    {
        abort_unless(in_array($width, config('shop.image_widths'), true), 404);
        $path = rawurldecode($path);
        abort_if(str_contains($path, '..') || ! str_ends_with($path, '.webp'), 404);

        $sourceRel = substr($path, 0, -5);
        $source = storage_path('app/public/media/'.$sourceRel);
        abort_unless(is_file($source), 404);

        $target = public_path("thumbs/{$width}/{$path}");
        if (! is_file($target)) {
            File::ensureDirectoryExists(dirname($target));
            $img = @imagecreatefromstring(file_get_contents($source));
            abort_unless($img, 404);
            $w = imagesx($img);
            $h = imagesy($img);
            if ($w > $width) {
                $nh = (int) round($h * $width / $w);
                $resized = imagecreatetruecolor($width, $nh);
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                imagecopyresampled($resized, $img, 0, 0, 0, 0, $width, $nh, $w, $h);
                imagedestroy($img);
                $img = $resized;
            } else {
                imagepalettetotruecolor($img);
                imagesavealpha($img, true);
            }
            imagewebp($img, $target, 80);
            imagedestroy($img);
        }

        return response()->file($target, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
