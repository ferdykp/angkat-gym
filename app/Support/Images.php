<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Imagick;

/**
 * Convention: every `.webp` exercise image has a small `.thumb.webp` sibling for lists.
 * Images that are not WebP (Imagick was missing when they were stored) have no thumbnail.
 */
final class Images
{
    public const FULL_WIDTH = 480;

    public const PHOTO_WIDTH = 960;

    /** Lists show 44–56 px squares; 200×150 still covers them at 2× pixel density. */
    public const THUMB_WIDTH = 200;

    public static function thumbPath(string $path): ?string
    {
        return str_ends_with($path, '.webp') ? substr($path, 0, -5).'.thumb.webp' : null;
    }

    /** Writes a WebP no wider than $width. Returns false when Imagick is unavailable (callers keep the original). */
    public static function webp(string $source, string $dest, int $width, int $quality = 72): bool
    {
        if (! extension_loaded('imagick')) {
            return false;
        }

        $img = new Imagick($source);
        $img->autoOrient(); // phone photos store rotation in EXIF
        if ($img->getImageWidth() > $width) {
            $img->thumbnailImage($width, 0);
        }
        $img->stripImage();
        $img->setImageFormat('webp');
        $img->setImageCompressionQuality($quality);
        $img->writeImage($dest);
        $img->clear();

        return true;
    }

    /** Full image + thumbnail; returns false when no WebP could be written. */
    public static function webpWithThumb(string $source, string $dest, int $width): bool
    {
        return self::webp($source, $dest, $width) && self::webp($dest, self::thumbPath($dest), self::THUMB_WIDTH, 70);
    }

    /** Stores an uploaded photo on the public disk as WebP + thumbnail (original file if Imagick is missing). */
    public static function storePhoto(UploadedFile $file, string $dir = 'exercise-photos'): string
    {
        $disk = Storage::disk('public');
        $path = $dir.'/'.Str::random(40).'.webp';
        $disk->makeDirectory($dir);

        return self::webpWithThumb($file->getRealPath(), $disk->path($path), self::PHOTO_WIDTH) ? $path : $file->store($dir, 'public');
    }

    /** Deletes photos and their thumbnails from the public disk. */
    public static function deletePhotos(array $paths): void
    {
        Storage::disk('public')->delete(collect($paths)->flatMap(fn ($p) => [$p, self::thumbPath($p)])->filter()->all());
    }
}
