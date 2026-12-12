<?php

namespace App\Services;

use Picqer\Barcode\BarcodeGeneratorHTML;
use Picqer\Barcode\BarcodeGeneratorPNG;
use Picqer\Barcode\BarcodeGeneratorSVG;

class BarcodeService
{
    public static function html(string $code, int $widthFactor = 1, int $height = 36, string $color = '#1d2d3e'): string
    {
        $generator = new BarcodeGeneratorHTML();

        return $generator->getBarcode($code, $generator::TYPE_CODE_128, max(1, $widthFactor), $height, $color);
    }

    public static function svg(string $code, int $widthFactor = 2, int $height = 42, string $color = '#1d2d3e'): string
    {
        $generator = new BarcodeGeneratorSVG();

        return $generator->getBarcode($code, $generator::TYPE_CODE_128, $widthFactor, $height, $color);
    }

    public static function pngDataUri(string $code, int $widthFactor = 2, int $height = 46): string
    {
        if (! extension_loaded('gd') && ! extension_loaded('imagick')) {
            return self::svgDataUri($code, $widthFactor, $height);
        }

        $generator = new BarcodeGeneratorPNG();
        $png = $generator->getBarcode($code, $generator::TYPE_CODE_128, $widthFactor, $height, [29, 45, 62]);

        return 'data:image/png;base64,'.base64_encode($png);
    }

    public static function svgDataUri(string $code, int $widthFactor = 2, int $height = 46): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($code, $widthFactor, $height, '#000000'));
    }
}
