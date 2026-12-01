<?php

namespace App\Support;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * A partner logo prepared for a row of logos: one grey, one strength, and sized so that wide, tall, light and
 * heavy logos all carry the same visual weight. A second copy keeps the logo's own colours at the same size, to
 * show on hover. Both are made once from the uploaded logo and kept beside it.
 */
class LogoMark
{
    private const File = 'mark-v1.png';

    private const ColourFile = 'mark-colour-v1.png';

    private const Canvas = [528, 210];

    /** Largest drawn width and height, and the target area, all in canvas pixels (three times the display size). */
    private const MaxWidth = 480;

    private const MaxHeight = 186;

    private const Area = 38000;

    private const Ink = [74, 74, 86];

    /** @return array<string, mixed>|null The logo as uploaded when a mark cannot be made. */
    public static function for(?Media $media): ?array
    {
        $image = $media?->toImage();
        if (! $image) {
            return $image;
        }

        try {
            $disk = Storage::disk('public');
            $path = $media->directory.'/'.self::File;
            $colour = $media->directory.'/'.self::ColourFile;
            if (! $disk->exists($path) || ! $disk->exists($colour)) {
                $width = collect($media->availableWidths())->filter(fn (int $w): bool => $w <= 800)->max() ?? min($media->availableWidths());
                $marks = self::draw((string) $disk->get($media->variantPath($width, Media::Format)));
                if ($marks === null) {
                    return $image;
                }
                $disk->put($path, $marks[0]);
                $disk->put($colour, $marks[1]);
            }

            return array_merge($image, [
                'src' => $disk->url($path), 'colour' => $disk->url($colour), 'srcset' => null,
                'width' => self::Canvas[0], 'height' => self::Canvas[1],
            ]);
        } catch (Throwable $e) {
            report($e);

            return $image;
        }
    }

    /** @return array{0: string, 1: string}|null The grey mark and its colour copy, as PNG files. */
    private static function draw(string $bytes): ?array
    {
        $source = function_exists('imagecreatefromstring') ? @imagecreatefromstring($bytes) : false;
        if (! $source) {
            return null;
        }
        imagepalettetotruecolor($source);
        [$width, $height] = [imagesx($source), imagesy($source)];

        // How dark each pixel is against white; transparent counts as white.
        $dark = [];
        $histogram = array_fill(0, 256, 0);
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $c = imagecolorat($source, $x, $y);
                $opacity = 1 - (($c >> 24) & 127) / 127;
                $light = 0.299 * (($c >> 16) & 255) + 0.587 * (($c >> 8) & 255) + 0.114 * ($c & 255);
                $value = (int) round((255 - $light) * $opacity);
                $dark[$y][$x] = $value;
                if ($value > 20) {
                    $histogram[$value]++;
                }
            }
        }

        // The strength of the logo's own ink, so that a pale logo ends up as dark as a black one.
        $ink = array_sum($histogram);
        if ($ink === 0) {
            return null;
        }
        $seen = 0;
        $strength = 255;
        foreach ($histogram as $value => $count) {
            $seen += $count;
            if ($seen >= $ink * 0.6) {
                $strength = max(40, $value);
                break;
            }
        }

        [$left, $top, $right, $bottom, $total] = [$width, $height, -1, -1, 0.0];
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                // The curve lifts the paler parts of two-tone logos and fine line work.
                $a = $dark[$y][$x] > 20 ? min(1, $dark[$y][$x] / $strength) ** 0.65 : 0;
                $dark[$y][$x] = $a;
                if ($a > 0.15) {
                    [$left, $top, $right, $bottom] = [min($left, $x), min($top, $y), max($right, $x), max($bottom, $y)];
                    $total += $a;
                }
            }
        }
        if ($right < $left) {
            return null;
        }
        [$w, $h] = [$right - $left + 1, $bottom - $top + 1];

        $trimmed = self::blank($w, $h);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $alpha = (int) round(127 * (1 - $dark[$top + $y][$left + $x]));
                imagesetpixel($trimmed, $x, $y, imagecolorallocatealpha($trimmed, ...[...self::Ink, $alpha]));
            }
        }

        // Equal area, nudged smaller for solid logos and larger for fine ones.
        $area = self::Area * max(0.8, min(1.2, (0.4 / max(0.05, $total / ($w * $h))) ** 0.35));
        $scale = min(sqrt($area / ($w * $h)), self::MaxWidth / $w, self::MaxHeight / $h);
        [$tw, $th] = [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];

        $canvas = self::blank(...self::Canvas);
        imagecopyresampled($canvas, $trimmed, intdiv(self::Canvas[0] - $tw, 2), intdiv(self::Canvas[1] - $th, 2), 0, 0, $tw, $th, $w, $h);

        // The same part of the logo in its own colours, drawn on white (which the page blends away).
        $colour = imagecreatetruecolor(...self::Canvas);
        imagefill($colour, 0, 0, imagecolorallocate($colour, 255, 255, 255));
        imagealphablending($source, false);
        imagecopyresampled($colour, $source, intdiv(self::Canvas[0] - $tw, 2), intdiv(self::Canvas[1] - $th, 2), $left, $top, $tw, $th, $w, $h);

        return [self::png($canvas), self::png($colour)];
    }

    private static function png(\GdImage $image): string
    {
        ob_start();
        imagepng($image, null, 9);

        return (string) ob_get_clean();
    }

    private static function blank(int $width, int $height): \GdImage
    {
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 255, 255, 255, 127));

        return $image;
    }
}
