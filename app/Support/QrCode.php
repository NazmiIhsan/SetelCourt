<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

/**
 * QR code as a PNG. Email apps such as Gmail don't show SVG, and the PNG is
 * written by hand so the server doesn't need the GD or Imagick extensions.
 */
class QrCode
{
    public static function png(string $text, int $scale = 8, int $margin = 4): string
    {
        $matrix = Encoder::encode($text, ErrorCorrectionLevel::M())->getMatrix();
        $modules = $matrix->getWidth();
        $size = ($modules + 2 * $margin) * $scale;

        $white = str_repeat("\xFF", $scale);
        $black = str_repeat("\x00", $scale);
        $pixels = '';
        for ($y = -$margin; $y < $modules + $margin; $y++) {
            $row = "\x00"; // PNG filter type: none
            for ($x = -$margin; $x < $modules + $margin; $x++) {
                $dark = $x >= 0 && $x < $modules && $y >= 0 && $y < $modules && $matrix->get($x, $y) === 1;
                $row .= $dark ? $black : $white;
            }
            $pixels .= str_repeat($row, $scale);
        }

        $chunk = fn (string $type, string $data) => pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));

        return "\x89PNG\r\n\x1a\n"
            . $chunk('IHDR', pack('NNCCCCC', $size, $size, 8, 0, 0, 0, 0)) // 8-bit greyscale
            . $chunk('IDAT', gzcompress($pixels))
            . $chunk('IEND', '');
    }
}
