<?php

namespace App\Services\Pdf;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;

final class QrCodeService
{
    public function dataUri(string $payload, int $size = 220, int $margin = 6): string
    {
        $writer = extension_loaded('gd') ? new PngWriter : new SvgWriter;

        return Builder::create()
            ->writer($writer)
            ->data($payload)
            ->encoding(new Encoding('UTF-8'))
            ->errorCorrectionLevel(ErrorCorrectionLevel::Medium)
            ->size($size)
            ->margin($margin)
            ->build()
            ->getDataUri();
    }
}
