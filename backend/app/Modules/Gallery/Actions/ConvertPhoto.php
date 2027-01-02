<?php

declare(strict_types=1);

namespace App\Modules\Gallery\Actions;

use App\Modules\Gallery\Enums\PhotoSize;
use GdImage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Recompresse une photo recue.
 *
 * Seuls les pixels sont repris : position GPS, date, appareil et tout contenu cache dans le fichier disparaissent.
 */
final readonly class ConvertPhoto
{
    /** La conversion demande jusqu'a 130 Mo a cette taille : a accorder avec docker/php/uploads.ini. */
    public const MAX_PIXELS = 16_000_000;

    private const QUALITY = 82;

    /**
     * Renvoie les versions a conserver, en JPEG.
     *
     * @return array{width: int, height: int, files: array<string, string>}
     *
     * @throws ValidationException image illisible ou trop grande
     */
    public function handle(string $path): array
    {
        // Les dimensions sont lues avant le decodage : un petit fichier peut contenir une image demesuree.
        [$width, $height, $type] = @getimagesize($path) ?: throw $this->refused('unreadable');

        if ($width * $height > self::MAX_PIXELS) {
            throw $this->refused('too_many_pixels');
        }
        $source = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        } ?: throw $this->refused('unreadable');

        // Reduite avant d'etre tournee, pour menager la memoire.
        $full = $this->resize($source, PhotoSize::Full);
        unset($source);
        $full = $this->straighten($full, $type === IMAGETYPE_JPEG ? $this->orientation($path) : 1);

        return [
            'width' => imagesx($full),
            'height' => imagesy($full),
            'files' => [
                PhotoSize::Full->value => $this->encode($full),
                PhotoSize::Thumb->value => $this->encode($this->resize($full, PhotoSize::Thumb)),
            ],
        ];
    }

    /**
     * Reduit l'image sans la deformer ; une petite image garde sa taille. La transparence devient blanche.
     */
    private function resize(GdImage $image, PhotoSize $size): GdImage
    {
        $scale = min(1, $size->pixels() / max(imagesx($image), imagesy($image)));
        $width = max(1, (int) round(imagesx($image) * $scale));
        $height = max(1, (int) round(imagesy($image) * $scale));

        $result = imagecreatetruecolor($width, $height);
        imagefilledrectangle($result, 0, 0, $width, $height, (int) imagecolorallocate($result, 255, 255, 255));
        imagecopyresampled($result, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $result;
    }

    /**
     * Applique l'orientation notee par l'appareil, qui disparait avec les metadonnees.
     */
    private function straighten(GdImage $image, int $orientation): GdImage
    {
        // Angles dans le sens inverse des aiguilles d'une montre.
        $angle = match ($orientation) {
            3, 4 => 180,
            5, 6 => 270,
            7, 8 => 90,
            default => 0,
        };
        if ($angle !== 0) {
            $image = imagerotate($image, $angle, 0) ?: throw new RuntimeException('Rotation impossible.');
        }
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }

    /**
     * Lit l'orientation EXIF, de 1 a 8.
     */
    private function orientation(string $path): int
    {
        $exif = @exif_read_data($path);
        $value = is_array($exif) ? ($exif['Orientation'] ?? 1) : 1;

        return is_int($value) ? $value : 1;
    }

    /**
     * Produit le JPEG.
     */
    private function encode(GdImage $image): string
    {
        ob_start();
        $done = imagejpeg($image, null, self::QUALITY);
        $content = (string) ob_get_clean();

        return $done && $content !== '' ? $content : throw new RuntimeException('Compression impossible.');
    }

    /**
     * Refus explique a l'utilisateur.
     */
    private function refused(string $reason): ValidationException
    {
        return ValidationException::withMessages(['photo' => __("gallery.$reason")]);
    }
}
