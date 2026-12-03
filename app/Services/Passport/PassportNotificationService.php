<?php

namespace App\Services\Passport;

use App\Models\PassportApplication;
use App\Models\PassportOfficeEmployee;
use App\Models\User;
use App\Notifications\CitizenActivity;
use Illuminate\Support\Str;

class PassportNotificationService
{
    public function notifyOfficeEmployees(
        PassportApplication $app,
        string $kind,
        string $eventSuffix,
        string $title,
        string $body,
        string $ability = 'can_review'
    ): void {
        $employeeIds = PassportOfficeEmployee::where('office_id', $app->office_id)
            ->where('is_active', true)
            ->where($ability, true)
            ->pluck('user_id');

        if ($employeeIds->isEmpty()) {
            return;
        }

        User::whereIn('id', $employeeIds)
            ->where('role', 'employee')
            ->where('is_active', true)
            ->eachById(function (User $employee) use ($app, $kind, $eventSuffix, $title, $body) {
                $this->sendToUser(
                    $employee,
                    'passport:' . $app->id . ':' . $eventSuffix,
                    $kind,
                    $title,
                    $body,
                    $app
                );
            });
    }

    public function notifyCitizen(
        PassportApplication $app,
        string $kind,
        string $eventSuffix,
        string $title,
        string $body,
        ?int $documentId = null,
        bool $email = false
    ): void {
        $citizen = $app->applicant;
        if (! $citizen || ! $citizen->is_active || $citizen->role !== 'citizen') {
            return;
        }

        $this->sendToUser(
            $citizen,
            'passport:' . $app->id . ':' . $eventSuffix,
            $kind,
            $title,
            $body,
            $app,
            $documentId,
            $email
        );
    }

    private function sendToUser(
        User $recipient,
        string $eventKey,
        string $kind,
        string $title,
        string $body,
        PassportApplication $app,
        ?int $documentId = null,
        bool $email = false
    ): void {
        $payload = [
            'kind' => $kind,
            'title' => $title,
            'body' => Str::limit($body, 600),
            'occurred_at' => now()->toIso8601String(),
            'request_reference' => $app->application_number,
            'passport_application_id' => $app->id,
            'office_id' => $app->office_id,
            'office_name' => $app->office?->name,
            'governorate_name' => $app->governorate?->name,
            'holder_name' => $app->holderName(),
            'holder_type_label' => PassportApplication::HOLDER_TYPES[$app->passport_holder_type] ?? $app->passport_holder_type,
            'status' => $app->application_status,
            'status_label' => $app->statusLabel(),
            'submitted_at' => $app->submitted_at?->format('Y-m-d H:i'),
        ];

        $recipient->notifyNow(new CitizenActivity(
            $eventKey,
            $payload,
            $app->citizen_service_request_id,
            $documentId,
            $email
        ));
    }
}
