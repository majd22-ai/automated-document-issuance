<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class LostCardCase extends Model
{
    protected $hidden = ['submission_token', 'active_key', 'report_token', 'otp_hash'];

    protected function casts(): array
    {
        return [
            'citizen_confirmed_at' => 'datetime',
            'otp_sent_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'otp_verified_at' => 'datetime',
            'otp_attempts' => 'integer',
        ];
    }

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(CitizenServiceRequest::class);
    }

    public function replacementForm(): BelongsTo
    {
        return $this->belongsTo(IdentityCardForm::class, 'replacement_form_id');
    }

    public function police(): HasOne
    {
        return $this->hasOne(MockPoliceLossReport::class);
    }

    public function notice(): HasOneThrough
    {
        return $this->hasOneThrough(MockNewspaperLossNotice::class, MockPoliceLossReport::class);
    }

    public function simulatedPoliceReport(): BelongsTo
    {
        return $this->belongsTo(SimulatedPoliceReport::class, 'simulated_police_report_id');
    }

    public function simulatedPublicationRequest(): BelongsTo
    {
        return $this->belongsTo(SimulatedPublicationRequest::class, 'simulated_publication_request_id');
    }

    public function hasValidSimulationEvidence(): bool
    {
        if (! $this->simulated_police_report_id || ! $this->simulated_publication_request_id) {
            return false;
        }

        $report = $this->simulatedPoliceReport;
        $publication = $this->simulatedPublicationRequest;

        return $report !== null
            && $publication !== null
            && (int) $report->citizen_id === (int) $this->user_id
            && (int) $publication->citizen_id === (int) $this->user_id
            && (int) $publication->police_report_id === (int) $report->id
            && $this->otp_verified_at !== null
            && $this->citizen_confirmed_at !== null;
    }

    public function ready(): bool
    {
        return $this->police?->status === 'valid' && $this->notice?->status === 'published'
            && filled($this->notice->published_on) && filled($this->notice->issue_number) && $this->notice->page_number > 0;
    }

    public function confirmedForReplacement(): bool
    {
        return $this->citizen_confirmed_at !== null || $this->ready();
    }
}
