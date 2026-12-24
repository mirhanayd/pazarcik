<?php

declare(strict_types=1);

namespace Modules\Kktc\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Throwable;

class ImageSanitizer
{
    private const MAX_EDGE = 2400;

    public static function sanitize(UploadedFile $file, string $field = 'images'): string
    {
        try {
            $source = @imagecreatefromstring((string) file_get_contents((string) $file->getRealPath()));

            if ($source === false) {
                throw new \RuntimeException('Unsupported image.');
            }

            $source = self::upright($source, (string) $file->getRealPath());
            $width = imagesx($source);
            $height = imagesy($source);
            $scale = min(1, self::MAX_EDGE / max($width, $height));

            if ($scale < 1) {
                $resized = imagescale($source, (int) round($width * $scale), (int) round($height * $scale));
                imagedestroy($source);
                $source = $resized;
            }

            $target = tempnam(sys_get_temp_dir(), 'pzr-');
            $path = $target.'.jpg';
            @unlink($target);

            $canvas = imagecreatetruecolor(imagesx($source), imagesy($source));
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
            imagecopy($canvas, $source, 0, 0, 0, 0, imagesx($source), imagesy($source));
            imagejpeg($canvas, $path, 86);
            imagedestroy($canvas);
            imagedestroy($source);

            return $path;
        } catch (Throwable) {
            throw ValidationException::withMessages([$field => [__('kktc::api.image_unreadable')]]);
        }
    }

    private static function upright(GdImage $image, string $path): GdImage
    {
        $metadata = @exif_read_data($path);
        $orientation = (int) ($metadata['Orientation'] ?? 1);
        $angle = match ($orientation) {
            3, 4 => 180,
            5, 6 => 270,
            7, 8 => 90,
            default => 0,
        };

        if ($angle !== 0) {
            $image = imagerotate($image, $angle, 0);
        }

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }
}
