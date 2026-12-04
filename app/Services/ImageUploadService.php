<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

class ImageUploadService
{
    public function storeCompressedImage(
        UploadedFile $file,
        string $directory,
        string $disk = 'public',
        int $maxWidth = 1280,
        int $quality = 80
    ): string {
        $manager = ImageManager::usingDriver(Driver::class);
        $image = $manager->decodePath($file->getRealPath());

        if ($image->width() > $maxWidth) {
            $image->scaleDown(width: $maxWidth);
        }

        $preferWebp = function_exists('imagewebp');
        $format = $preferWebp ? Format::WEBP : Format::JPEG;
        $extension = $preferWebp ? 'webp' : 'jpg';

        $encoded = $image->encodeUsingFormat($format, quality: $quality);

        $filename = Str::uuid()->toString() . '.' . $extension;
        $relativePath = trim($directory, '/') . '/' . $filename;

        Storage::disk($disk)->put($relativePath, $encoded->toString());

        return $relativePath;
    }

    public function deleteIfExists(?string $path, string $disk = 'public'): void
    {
        if ($path && Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }
}
