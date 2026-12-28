<?php

namespace App\Services\Images;

use GdImage;
use RuntimeException;

class ImageOptimizer
{
    /** @return array{width: int, height: int} */
    public function encode(string $sourcePath, string $destinationPath, string $mimeType): array
    {
        $image = @imagecreatefromstring(file_get_contents($sourcePath));
        if ($image === false) {
            throw new RuntimeException('Unable to decode image.');
        }

        if ($mimeType === 'image/jpeg') {
            $exif = @exif_read_data($sourcePath);
            $image = $this->orient($image, (int) ($exif['Orientation'] ?? 1));
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        $quality = $mimeType === 'image/png' ? IMG_WEBP_LOSSLESS : 90;
        if (! imagewebp($image, $destinationPath, $quality)) {
            throw new RuntimeException('Unable to encode WebP image.');
        }

        return ['width' => imagesx($image), 'height' => imagesy($image)];
    }

    private function orient(GdImage $image, int $orientation): GdImage
    {
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        if ($rotated === false) {
            throw new RuntimeException('Unable to orient image.');
        }

        return $rotated;
    }
}
