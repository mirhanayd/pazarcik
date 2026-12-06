<?php

declare(strict_types=1);

namespace Modules\Kktc\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Yüklenen fotoğrafı GD ile yeniden kodlar. Böylece EXIF bilgisi (özellikle GPS konumu)
 * sunucuya hiç kaydedilmez. Mobil uygulama fotoğrafı yüklemeden önce döndürmeyi
 * (orientation) piksele işlediği için EXIF'in atılması görüntüyü bozmaz.
 */
class ImageSanitizer
{
    private const MAX_EDGE = 2400;

    /** @return string Geçici dosyanın yolu; çağıran işi bitince silmeli. */
    public static function sanitize(UploadedFile $file, string $field = 'images'): string
    {
        try {
            $source = @imagecreatefromstring((string) file_get_contents((string) $file->getRealPath()));

            if ($source === false) {
                throw new \RuntimeException('Unsupported image.');
            }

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

            // PNG şeffaflığı beyaza oturtulur.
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
}
