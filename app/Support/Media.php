<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Builds image URLs for photos that are either uploaded to the public disk
 * (WebP, with a "-sm" small copy from ImageOptimizer) or sample photos linked by URL.
 */
class Media
{
    public static function url(?string $path, bool $small = false): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $small ? Str::replace('w=1600', 'w=800', $path) : $path;
        }

        if ($small && Str::endsWith($path, '.webp')) {
            $smallPath = Str::replaceLast('.webp', '-sm.webp', $path);

            if (Storage::disk('public')->exists($smallPath)) {
                return Storage::disk('public')->url($smallPath);
            }
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * Delete an uploaded photo and its small copy. Linked sample photos are left alone.
     */
    public static function delete(?string $path): void
    {
        if (blank($path) || Str::startsWith($path, ['http://', 'https://'])) {
            return;
        }

        Storage::disk('public')->delete([$path, Str::replaceLast('.webp', '-sm.webp', $path)]);
    }
}
