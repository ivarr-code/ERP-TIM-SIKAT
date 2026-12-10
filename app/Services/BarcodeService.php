<?php

namespace App\Services;

use Picqer\Barcode\BarcodeGeneratorPNG;
use Picqer\Barcode\BarcodeGeneratorSVG;

class BarcodeService
{
    public static function svg(string $code, int $widthFactor = 2, int $height = 42, string $color = '#1d2d3e'): string
    {
        $generator = new BarcodeGeneratorSVG();

        return $generator->getBarcode($code, $generator::TYPE_CODE_128, $widthFactor, $height, $color);
    }

    public static function pngDataUri(string $code, int $widthFactor = 2, int $height = 46): string
    {
        $generator = new BarcodeGeneratorPNG();
        $png = $generator->getBarcode($code, $generator::TYPE_CODE_128, $widthFactor, $height, [29, 45, 62]);

        return 'data:image/png;base64,'.base64_encode($png);
    }

    public static function svgDataUri(string $code, int $widthFactor = 2, int $height = 46): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($code, $widthFactor, $height, '#000000'));
    }
}
