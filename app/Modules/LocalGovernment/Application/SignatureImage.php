<?php

namespace App\Modules\LocalGovernment\Application;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Prepares an uploaded signature for the back of the farmer registry card.
 *
 * A signature usually arrives as a phone photo or scan of ink on paper. The card needs
 * dark ink on a clean white ground, trimmed to the strokes, so the small signature space
 * is not wasted on margins. Re-encoding also discards the upload's metadata (a phone
 * photo may carry a location) and guarantees that the stored bytes are a plain image.
 */
final class SignatureImage
{
    private const WORKING_SIDE = 1600;

    private const MAX_WIDTH = 1200;

    private const MAX_HEIGHT = 480;

    /** Whether this server can clean signatures; without GD the validated upload is stored as it is. */
    public static function available(): bool
    {
        return function_exists('imagecreatefromstring') && function_exists('imagecropauto') && function_exists('imagepng');
    }

    /** @return string|null PNG bytes, or null when the image library is unavailable */
    public function normalize(UploadedFile $file): ?string
    {
        if (! self::available()) {
            return null;
        }
        $source = null;
        try {
            $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        } catch (Throwable) {
            // Reported to the uploader below; the framework has already validated the type.
        }
        if (! $source instanceof GdImage) {
            throw $this->unreadable('The signature image could not be read. Save it again as PNG or JPEG and retry.');
        }
        $source = $this->upright($source, $file);

        // Flatten onto white at a bounded working size, then reduce to grey levels.
        [$width, $height] = [imagesx($source), imagesy($source)];
        $scale = min(1, self::WORKING_SIDE / max($width, $height));
        $work = $this->blank(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        imagecopyresampled($work, $source, 0, 0, 0, 0, imagesx($work), imagesy($work), $width, $height);
        imagedestroy($source);
        imagefilter($work, IMG_FILTER_GRAYSCALE);

        [$ink, $paper] = $this->levels($work);
        if ($paper - $ink < 60) {
            throw $this->unreadable('No clear signature was found in this image. Sign with dark ink on plain white paper, crop the picture close to the signature and retry.');
        }

        // Remap the 256 grey levels instead of every pixel: paper becomes pure white, ink dark.
        imagetruecolortopalette($work, false, 256);
        $black = $ink + ($paper - $ink) * .12;
        $white = $ink + ($paper - $ink) * .72;
        for ($index = 0, $total = imagecolorstotal($work); $index < $total; $index++) {
            $level = imagecolorsforindex($work, $index)['red'];
            $value = (int) round(max(0, min(1, ($level - $black) / ($white - $black))) * 255);
            imagecolorset($work, $index, $value, $value, $value);
        }
        imagepalettetotruecolor($work);

        $trimmed = imagecropauto($work, IMG_CROP_THRESHOLD, .04, 0xFFFFFF);
        imagedestroy($work);
        if (! $trimmed instanceof GdImage || imagesx($trimmed) < 60 || imagesy($trimmed) < 16) {
            throw $this->unreadable('No clear signature was found in this image. Sign with dark ink on plain white paper, crop the picture close to the signature and retry.');
        }

        // A thin white margin keeps the strokes off the edge, then fit the stored size.
        [$width, $height] = [imagesx($trimmed), imagesy($trimmed)];
        $margin = (int) ceil(max($width, $height) * .03);
        $scale = min(1, self::MAX_WIDTH / ($width + 2 * $margin), self::MAX_HEIGHT / ($height + 2 * $margin));
        $result = $this->blank(max(1, (int) round(($width + 2 * $margin) * $scale)), max(1, (int) round(($height + 2 * $margin) * $scale)));
        imagecopyresampled($result, $trimmed, (int) round($margin * $scale), (int) round($margin * $scale), 0, 0,
            (int) round($width * $scale), (int) round($height * $scale), $width, $height);
        imagedestroy($trimmed);

        ob_start();
        imagepng($result, null, 9);
        $bytes = (string) ob_get_clean();
        imagedestroy($result);
        if ($bytes === '') {
            throw $this->unreadable('The signature image could not be prepared. Retry with a PNG or JPEG file.');
        }

        return $bytes;
    }

    /** Phone cameras record rotation as metadata, which the image library does not apply by itself. */
    private function upright(GdImage $image, UploadedFile $file): GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }
        try {
            $orientation = (int) ((@exif_read_data($file->getRealPath()) ?: [])['Orientation'] ?? 1);
        } catch (Throwable) {
            return $image;
        }
        $degrees = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
        $rotated = $degrees !== 0 ? imagerotate($image, $degrees, 0xFFFFFF) : false;
        if (! $rotated instanceof GdImage) {
            return $image;
        }
        imagedestroy($image);

        return $rotated;
    }

    /**
     * The grey level of the ink and of the paper, from a bounded sample grid.
     *
     * @return array{int, int}
     */
    private function levels(GdImage $image): array
    {
        [$width, $height] = [imagesx($image), imagesy($image)];
        $step = max(1, (int) floor(sqrt($width * $height / 60000)));
        $histogram = array_fill(0, 256, 0);
        $samples = 0;
        for ($y = 0; $y < $height; $y += $step) {
            for ($x = 0; $x < $width; $x += $step) {
                $histogram[(imagecolorat($image, $x, $y) >> 16) & 0xFF]++;
                $samples++;
            }
        }
        // Paper covers most of the picture; ink is its darkest sliver.
        $level = function (float $share) use ($histogram, $samples): int {
            $seen = 0;
            foreach ($histogram as $value => $count) {
                $seen += $count;
                if ($seen >= $samples * $share) {
                    return $value;
                }
            }

            return 255;
        };

        return [$level(.001), $level(.5)];
    }

    private function blank(int $width, int $height): GdImage
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));

        return $image;
    }

    private function unreadable(string $message): ValidationException
    {
        return ValidationException::withMessages(['signature' => $message]);
    }
}
