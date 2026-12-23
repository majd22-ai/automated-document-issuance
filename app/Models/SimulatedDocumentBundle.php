<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SimulatedDocumentBundle extends Model
{
    protected $fillable = [
        'citizen_id',
        'police_report_id',
        'publication_request_id',
        'bundle_number',
        'pdf_path',
    ];

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'citizen_id');
    }

    public function policeReport(): BelongsTo
    {
        return $this->belongsTo(SimulatedPoliceReport::class, 'police_report_id');
    }

    public function publicationRequest(): BelongsTo
    {
        return $this->belongsTo(SimulatedPublicationRequest::class, 'publication_request_id');
    }

    public function downloadFilename(): string
    {
        $reportNum = $this->policeReport?->report_number ?? $this->bundle_number;

        return 'حافظة_مستندات_بدل_فاقد_'.$reportNum.'.pdf';
    }
}
