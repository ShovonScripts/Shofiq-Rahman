<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Automatically optimizes uploaded images using PHP GD:
 * - Fixes mobile EXIF rotation
 * - Proportionally downscales oversized images (never upscales)
 * - Converts to high-quality WebP (preserves transparency)
 * - Falls back to original file if WebP isn't smaller or format is unsupported
 */
class ImageOptimizationService
{
    /**
     * Optimize and store an uploaded image on the given disk.
     *
     * @return string Relative path inside the disk (e.g., "covers/abc123.webp")
     */
    public function store(
        UploadedFile $file,
        string $directory,
        int $maxWidth = 1600,
        int $maxHeight = 1600,
        int $quality = 82,
        string $disk = 'public'
    ): string {
        $directory = trim($directory, '/');

        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            return $file->store($directory, $disk);
        }

        $mime = (string) $file->getMimeType();
        if (! in_array($mime, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'], true)) {
            return $file->store($directory, $disk);
        }

        try {
            $sourcePath = $file->getRealPath();
            if (! $sourcePath || ! is_file($sourcePath)) {
                return $file->store($directory, $disk);
            }

            $originalSize = @filesize($sourcePath) ?: 0;
            $image = $this->createImageResource($sourcePath, $mime);
            if (! $image) {
                return $file->store($directory, $disk);
            }

            // Auto-orient JPEG images from phone cameras
            if (in_array($mime, ['image/jpeg', 'image/jpg'], true) && function_exists('exif_read_data')) {
                $image = $this->applyExifOrientation($image, $sourcePath);
            }

            $origW = imagesx($image);
            $origH = imagesy($image);

            // Resize proportionally only when image exceeds bounds (never upscale)
            [$newW, $newH] = $this->fitWithinBounds($origW, $origH, $maxWidth, $maxHeight);
            $resized = false;

            if ($newW !== $origW || $newH !== $origH) {
                $canvas = imagecreatetruecolor($newW, $newH);
                if (! $canvas) {
                    imagedestroy($image);

                    return $file->store($directory, $disk);
                }

                // Preserve alpha transparency for PNG / WebP / GIF
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
                imagefilledrectangle($canvas, 0, 0, $newW, $newH, $transparent);

                imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
                imagedestroy($image);
                $image = $canvas;
                $resized = true;
            } else {
                // Ensure palette images (PNG-8/GIF) convert cleanly to truecolor for WebP
                if (! imageistruecolor($image)) {
                    imagepalettetotruecolor($image);
                }
                imagealphablending($image, false);
                imagesavealpha($image, true);
            }

            // Encode to WebP into memory buffer
            ob_start();
            $ok = imagewebp($image, null, max(40, min(95, $quality)));
            $webpBytes = ob_get_clean();
            imagedestroy($image);

            if (! $ok || ! is_string($webpBytes) || $webpBytes === '') {
                return $file->store($directory, $disk);
            }

            // If we didn't resize and the original is already smaller than WebP, keep original
            if (! $resized && $originalSize > 0 && strlen($webpBytes) >= $originalSize) {
                return $file->store($directory, $disk);
            }

            $filename = Str::random(40).'.webp';
            $relativePath = $directory !== '' ? "{$directory}/{$filename}" : $filename;

            Storage::disk($disk)->put($relativePath, $webpBytes, 'public');

            return $relativePath;
        } catch (\Throwable $e) {
            Log::warning('Image optimization failed, storing original.', [
                'directory' => $directory,
                'mime' => $mime,
                'error' => $e->getMessage(),
            ]);

            return $file->store($directory, $disk);
        }
    }

    /**
     * @return \GdImage|false
     */
    private function createImageResource(string $path, string $mime)
    {
        return match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            'image/gif' => @imagecreatefromgif($path),
            default => false,
        };
    }

    /**
     * @param  \GdImage  $image
     * @return \GdImage
     */
    private function applyExifOrientation($image, string $path)
    {
        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle !== 0) {
            $rotated = @imagerotate($image, $angle, 0);
            if ($rotated) {
                imagedestroy($image);

                return $rotated;
            }
        }

        return $image;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function fitWithinBounds(int $width, int $height, int $maxWidth, int $maxHeight): array
    {
        if ($width <= 0 || $height <= 0) {
            return [$width, $height];
        }

        if ($width <= $maxWidth && $height <= $maxHeight) {
            return [$width, $height];
        }

        $ratio = min($maxWidth / $width, $maxHeight / $height);

        return [
            max(1, (int) round($width * $ratio)),
            max(1, (int) round($height * $ratio)),
        ];
    }
}
