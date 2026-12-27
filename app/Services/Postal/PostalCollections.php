<?php

namespace App\Services\Postal;

use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\PostalCollection;
use App\Models\PostalCollector;
use App\Models\PostalOffice;
use App\Models\RequestCharge;
use App\Models\User;
use App\Services\DocumentRenewal;
use App\Services\Identity\IdentityJourney;
use App\Services\Identity\IdentityRenewals;
use App\Services\LostCardWorkflow;
use App\Services\Operations\AppointmentBookings;
use App\Services\Oversight\AuditTrail;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PostalCollections
{
    public static function citizenSimulationEnabled(): bool
    {
        return app()->environment(['local', 'testing']) && config('postal_network.citizen_simulation') === true;
    }

    public function collect(PostalCollector $collector, RequestCharge $charge, array $data, ?User $payer = null): PostalCollection
    {
        abort_unless($payer ? self::citizenSimulationEnabled() : (app()->environment(['local', 'testing']) && config('postal_network.enabled') === true), 403);
        validator($data, ['operation_token' => ['required', 'uuid'], 'amount' => ['missing'], 'status' => ['missing']])->validate();

        try {
            return DB::transaction(function () use ($collector, $charge, $data, $payer) {
                $expectedAuthVersion = $collector->auth_version;
                $request = $charge->application;
                $owner = User::whereKey($request->user_id)->lockForUpdate()->firstOrFail();
                GovernmentService::whereKey($request->government_service_id)->lockForUpdate()->firstOrFail();
                $request = CitizenServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
                $charge = RequestCharge::whereKey($charge->id)->lockForUpdate()->firstOrFail();
                $replacement = LostCardWorkflow::applies($request);
                $replacementJourney = $replacement && IdentityJourney::applies($request);
                $renewal = DocumentRenewal::applies($request);
                if ($payer) {
                    abort_unless($owner->is($payer) && $owner->is_active && $owner->role === 'citizen'
                        && (in_array($request->service_code, ['identity-first-issue', 'identity-renewal'], true) || $replacement || $renewal), 403);
                    if ((($replacement && ! $replacementJourney) || $renewal ? $charge->status === 'paid' : app(IdentityJourney::class)->paid($request)) && $charge->postalCollection) {
                        return $charge->postalCollection;
                    }
                }
                // Lock the collector/office too: disabling either must serialize with cash confirmation.
                $collector = PostalCollector::whereKey($collector->id)->lockForUpdate()->firstOrFail();
                abort_unless($expectedAuthVersion === null || $collector->auth_version === $expectedAuthVersion, 403);
                $office = PostalOffice::whereKey($collector->postal_office_id)->lockForUpdate()->firstOrFail();
                $collector->setRelation('office', $office);
                abort_unless($collector->canAccessPostalWorkspace(), 403);
                $hash = hash('sha256', json_encode([$collector->id, $office->id, $charge->id, $charge->amount, $charge->currency], JSON_THROW_ON_ERROR));
                $existing = PostalCollection::where('operation_token', $data['operation_token'])->first();
                if ($existing) {
                    if (! hash_equals($existing->command_hash, $hash)) {
                        $this->fail('رمز التحصيل مستخدم لعملية مختلفة.');
                    }

                    return $existing;
                }
                $payable = ($replacement && ! $replacementJourney) || $renewal ? $request->status === 'approved' : IdentityJourney::applies($request) && $request->status === 'accepted';
                if (($renewal || $request->service_code === 'identity-renewal' || $replacementJourney) && ! app(AppointmentBookings::class)->existingForAcceptance($request)) {
                    $this->fail('يلزم موعد استلام قائم قبل سداد الفاتورة.');
                }
                $hasWalletPaid = $charge->mockWalletPayments()->where('status', \App\Services\Payment\MockPaymentGateway::STATUS_SUCCESS)->exists();
                if (! $payable || ! $charge->invoice_number
                    || ! in_array($charge->status, ['due', 'refunded'], true) || $charge->amount === '0.00' || $charge->amount !== $request->service_fee
                    || $charge->currency !== $request->service_currency || $charge->user_id !== $request->user_id
                    || $charge->government_service_id !== $request->government_service_id
                    || $charge->payment()->exists() || $charge->postalCollection()->exists() || $hasWalletPaid) {
                    $this->fail('الفاتورة غير قابلة للتحصيل أو سبق سدادها؛ تحقق من السند قبل استلام النقد مرة أخرى.');
                }
                $receipt = (new PostalCollection)->forceFill(['request_charge_id' => $charge->id, 'postal_collector_id' => $collector->id,
                    'postal_office_id' => $office->id, 'receipt_reference' => 'POST-'.Str::ulid(), 'operation_token' => $data['operation_token'],
                    'command_hash' => $hash, 'amount' => $charge->amount, 'currency' => $charge->currency, 'collected_at' => now()]);
                $receipt->save();
                $charge->forceFill(['status' => 'paid'])->save();
                if ($renewal) {
                    $request->appointments()->where('status', 'booked')->update(['status' => 'confirmed']);
                    $visit = $request->appointments()->whereIn('status', ['booked', 'confirmed'])->with('slot')->latest('id')->first()?->slot;
                    $visitDetails = $visit
                        ? ' الموعد المحدد من الموظف: '.$visit->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i').' في '.$visit->center.'.'
                        : '';
                    $documentLabel = $request->service_code === 'passport-renewal' ? 'جواز السفر المجدد' : 'رخصة القيادة المجددة';
                    app(IdentityJourney::class)->notify($owner, $request, 'renewal-paid:'.$receipt->id,
                        'تم قبول طلب إصدار '.$documentLabel, 'تم سداد رسوم الطلب رقم '.$request->reference.' بنجاح.'.$visitDetails.' افتح التفاصيل لعرض بيانات الطلب والموعد وخطوات استلام الوثيقة.', 'renewal_paid');
                }
                app(AuditTrail::class)->record('postal_collection_confirmed', PostalCollection::class, $receipt->id, $payer,
                    changes: ['status' => 'paid', 'action' => $payer ? 'citizen_simulated_payment' : 'local_cash_collection']);
                $journey = app(IdentityJourney::class);
                $appointment = $request->appointments()->whereIn('status', ['booked', 'confirmed'])->with('slot')->latest('id')->first()?->slot;
                $body = 'تم تأكيد سداد الفاتورة '.$charge->invoice_number.' بقيمة '.$charge->amount.' '.$charge->currency.'، السند '.$receipt->receipt_reference
                    .($replacement ? '. سيصلك إشعار عند تجهيز البطاقة للاستلام الشخصي.'
                        : ($appointment ? ($request->service_code === 'identity-renewal' ? '. موعد استلامك ' : '. موعد حضورك ').$appointment->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i').' في '.$appointment->center.'.' : '. سيحدد الموظف موعد حضورك.'));
                $firstIssue = $request->service_code === 'identity-first-issue';
                $citizenBody = $firstIssue
                    ? 'تم دفع رسوم خدمة إصدار بطاقتك الشخصية. يرجى الحضور إلى مصلحة الأحوال المدنية لاستكمال الإجراءات التي تتطلب حضورك. اضغط «فتح التفاصيل» لعرض الموعد وتعليمات الزيارة.'
                    : $body;
                if ($request->service_code === 'identity-renewal' || $replacementJourney) {
                    app(IdentityRenewals::class)->notifyPaid($request);
                } elseif (! $renewal) {
                    $journey->notify($request->citizen, $request, 'postal:'.$receipt->id,
                        $firstIssue ? 'تم دفع رسوم إصدار بطاقة شخصية' : 'تأكيد سداد رسوم الهوية', $citizenBody,
                        $firstIssue ? 'identity_first_issue_paid' : 'request_activity');
                }
                $staff = $request->assignee;
                if ($staff?->is_active && $staff->role === 'employee' && $staff->canReviewService($request->government_service_id, 'can_review')) {
                    $journey->notify($staff, $request, 'postal:'.$receipt->id, 'تم سداد طلب مسند إليك', $body);
                }
                $request->forceFill(['requirements_result' => null, 'requirements_checked_at' => null])->save();

                return $receipt;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $this->fail('تعارض تأكيد التحصيل أو رمز عملية مستخدم؛ ابحث برقم الفاتورة وتحقق من السند قبل إعادة المحاولة.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['invoice' => $message]);
    }
}
