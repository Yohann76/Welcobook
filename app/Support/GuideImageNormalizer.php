<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class GuideImageNormalizer
{
    /** A larger source can be accepted without allocating an unbounded decoded bitmap. */
    public const MAX_SOURCE_SIDE = 4096;

    public const MAX_UPLOAD_KB = 5120;

    private const MAX_RENDER_SIDE = 1600;

    private const MAX_RENDER_BYTES = 1_048_576;

    private const WEBP_QUALITY = 82;

    /** Decode, resize and re-encode so the stored WebP contains no original EXIF data. */
    public static function encode(UploadedFile $file): string
    {
        $bytes = $file->get();
        if ($bytes === false) {
            throw self::invalidImage();
        }

        $source = @imagecreatefromstring($bytes);
        if (! $source instanceof GdImage) {
            throw self::invalidImage();
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_RENDER_SIDE / max($width, $height));

        if ($scale < 1) {
            $source = imagescale($source, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
            if (! $source instanceof GdImage) {
                throw self::invalidImage();
            }
        }

        if ($file->getMimeType() === 'image/jpeg') {
            $exif = @exif_read_data($file->getPathname());
            $source = self::orient($source, (int) ($exif['Orientation'] ?? 1));
        }

        imagepalettetotruecolor($source);
        imagesavealpha($source, true);

        $stream = fopen('php://temp', 'w+b');
        if ($stream === false) {
            throw self::invalidImage();
        }

        try {
            if (! imagewebp($source, $stream, self::WEBP_QUALITY)) {
                throw self::invalidImage();
            }

            rewind($stream);
            $bytes = stream_get_contents($stream, self::MAX_RENDER_BYTES + 1);

            if ($bytes === false || $bytes === '' || strlen($bytes) > self::MAX_RENDER_BYTES) {
                throw self::invalidImage();
            }

            return base64_encode($bytes);
        } finally {
            fclose($stream);
        }
    }

    private static function orient(GdImage $source, int $orientation): GdImage
    {
        // EXIF orientations 2–8 encode mirror and/or quarter-turn operations.
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($source, IMG_FLIP_HORIZONTAL);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };

        if ($orientation === 4) {
            imageflip($source, IMG_FLIP_VERTICAL);
        }

        if ($angle === 0) {
            return $source;
        }

        $rotated = imagerotate($source, $angle, 0);

        return $rotated instanceof GdImage ? $rotated : throw self::invalidImage();
    }

    private static function invalidImage(): ValidationException
    {
        return ValidationException::withMessages(['image' => 'Cette image ne peut pas être traitée. Essayez un fichier JPG, PNG ou WebP plus léger.']);
    }
}
