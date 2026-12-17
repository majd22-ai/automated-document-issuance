<?php

namespace App\Providers;

use App\Services\Pdf\Contracts\PdfRenderer;
use App\Services\Pdf\DocumentTemplateManager;
use App\Services\Pdf\Renderers\MpdfRenderer;
use App\Services\Pdf\Templates\BirthCertificatePdf;
use App\Services\Pdf\Templates\DrivingLicensePdf;
use App\Services\Pdf\Templates\IdentityCardPdf;
use App\Services\Pdf\Templates\PassportPdf;
use Illuminate\Support\ServiceProvider;

class PdfServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PdfRenderer::class, MpdfRenderer::class);

        $this->app->singleton(DocumentTemplateManager::class, fn () => new DocumentTemplateManager([
            'identity' => new IdentityCardPdf,
            'birth_certificate' => new BirthCertificatePdf,
            'passport' => new PassportPdf,
            'driving_license' => new DrivingLicensePdf,
        ]));
    }
}
