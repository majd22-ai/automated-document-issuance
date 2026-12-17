<?php

namespace App\Services\Pdf;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;

final class QrCodeService
{
    public function dataUri(string $payload, int $size = 220, int $margin = 6): string
    {
        return Builder::create()
            ->writer(new PngWriter)
            ->data($payload)
            ->encoding(new Encoding('UTF-8'))
            ->errorCorrectionLevel(ErrorCorrectionLevel::Medium)
            ->size($size)
            ->margin($margin)
            ->build()
            ->getDataUri();
    }
}
