<?php

namespace App\Http\Controllers;

use App\Enums\DocumentVerificationState;
use App\Enums\PassportApplicationStatus as Status;
use App\Models\CitizenDocument;
use App\Models\PassportApplication;
use App\Models\PassportApplicationAttachment;
use App\Models\PassportFeeSetting;
use App\Models\PassportOffice;
use App\Models\PassportOfficeEmployee;
use App\Models\RequestCharge;
use App\Models\ResidenceGovernorate;
use App\Services\Issuance\ElectronicCopies;
use App\Services\Oversight\AuditTrail;
use App\Services\Passport\PassportCivilLookupService;
use App\Services\Passport\PassportNotificationService;
use App\Services\Passport\PassportWorkflow;
use App\Services\Pdf\Contracts\PdfRenderer;
use App\Services\Pdf\DocumentStorageService;
use App\Services\Pdf\DocumentTemplateManager;
use App\Services\Pdf\DocumentVersionService;
use App\Services\Pdf\PdfGenerator;
use App\Services\Pdf\QrCodeService;
use App\Services\Pdf\VerificationService;
use App\Services\Registration\MockCivilSystems;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PassportApplicationController extends Controller
{
    public function create(Request $request)
    {
        abort_unless(MockCivilSystems::enabled() && ! $request->user()->needsCitizenActivation(), 403);
        $offices = PassportOffice::where('is_active', true)->where('accepts_new_issuance', true)->orderBy('name')->get();
        $governorates = ResidenceGovernorate::orderBy('name')->get();
        $openApplications = PassportApplication::where('applicant_user_id', $request->user()->id)
            ->whereNotNull('active_holder_key')
            ->with('office')
            ->latest('id')
            ->get();
        $openSelf = $openApplications->firstWhere('passport_holder_type', 'self');

        return response()->view('passport.create', compact('offices', 'governorates', 'openApplications', 'openSelf'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function lookup(Request $request, PassportWorkflow $workflow)
    {
        [$holder, $guardian] = $workflow->identity($request->user(), $request->validate($this->identityRules()));

        return response()->json([
            'holder' => ! empty($holder['requires_guardianship_proof']) ? null : $holder['snapshot'],
            'guardian' => $guardian['snapshot'] ?? null,
            'requires_guardianship_proof' => (bool) ($holder['requires_guardianship_proof'] ?? false),
        ])
            ->header('Cache-Control', 'no-store, private');
    }

    public function submit(Request $request, PassportWorkflow $workflow)
    {
        $input = $request->validate($this->identityRules() + $this->extraRules() + [
            'governorate_id' => ['required', 'integer', 'exists:residence_governorates,id'],
            'office_id' => ['required', 'integer'], 'declaration' => ['accepted'],
        ] + $this->fileRules());
        $application = $workflow->submit($request->user(), $input, $request->file('files', []));

        return redirect()->route('citizen.passport.show', $application);
    }

    public function index(Request $request)
    {
        abort_unless(MockCivilSystems::enabled() && $request->user()->is_active, 404);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'governorate_id' => ['nullable', 'integer', 'exists:residence_governorates,id'],
            'office_id' => ['nullable', 'integer', 'exists:passport_offices,id'],
            'status' => ['nullable', Rule::in(array_map(fn ($s) => $s->value, Status::cases()))],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $applications = PassportApplication::with(['office.governorate', 'applicant'])->latest('id');
        if ($request->user()->role === 'employee') {
            $applications->whereIn('office_id', PassportOfficeEmployee::where('user_id', $request->user()->id)->where('is_active', true)
                ->where(fn ($query) => $query->where('can_review', true)->orWhere('can_approve', true)->orWhere('can_issue', true)
                    ->orWhere('can_deliver', true)->orWhere('can_view_reports', true))->select('office_id'));
        }

        if (filled($filters['search'] ?? null)) {
            $term = trim($filters['search']);
            $applications->where(function ($query) use ($term) {
                $query->where('application_number', 'like', '%'.$term.'%')
                    ->orWhere('holder_civil_snapshot', 'like', '%'.$term.'%')
                    ->orWhereHas('applicant', fn ($u) => $u->where('name', 'like', '%'.$term.'%')->orWhere('national_id', 'like', '%'.$term.'%'));
            });
        }
        if (filled($filters['governorate_id'] ?? null)) {
            $applications->where('governorate_id', (int) $filters['governorate_id']);
        }
        if (filled($filters['office_id'] ?? null)) {
            $applications->where('office_id', (int) $filters['office_id']);
        }
        if (filled($filters['status'] ?? null)) {
            $applications->where('application_status', $filters['status']);
        }
        if (filled($filters['date_from'] ?? null)) {
            $applications->whereDate('submitted_at', '>=', $filters['date_from']);
        }
        if (filled($filters['date_to'] ?? null)) {
            $applications->whereDate('submitted_at', '<=', $filters['date_to']);
        }

        $governorates = ResidenceGovernorate::orderBy('name')->get();
        $offices = PassportOffice::orderBy('name')->get();

        return response()->view('passport.index', [
            'applications' => $applications->paginate(20)->withQueryString(),
            'governorates' => $governorates,
            'offices' => $offices,
            'filters' => $filters,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function show(Request $request, PassportApplication $passport, PassportCivilLookupService $civil)
    {
        Gate::authorize('view', $passport);
        $passport->load(['office', 'currentAttachments', 'statusHistory', 'activeAppointment', 'documentRecord', 'serviceRequest.charge']);
        $checks = $request->user()->role === 'citizen' ? [] : $civil->verifyForEmployee($passport);
        $schedules = $checks ? $passport->office->schedules()->whereDate('schedule_date', '>=', today())
            ->where('is_active', true)->where('is_day_blocked', false)->whereColumn('booked_count', '<', 'capacity')
            ->orderBy('schedule_date')->orderBy('start_time')->get() : collect();

        return response()->view('passport.show', compact('passport', 'checks', 'schedules'))->header('Cache-Control', 'no-store, private');
    }

    public function file(PassportApplication $passport, PassportApplicationAttachment $file)
    {
        Gate::authorize('view', $passport);
        abort_unless($file->passport_application_id === $passport->id && $file->attachment?->intact(), 404);
        $attachment = $file->attachment;

        return response()->file(Storage::disk('attachments')->path($attachment->storage_path), [
            'Content-Type' => $attachment->mime_type, 'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "sandbox; default-src 'none'",
        ])->setPrivate();
    }

    public function correct(Request $request, PassportApplication $passport, PassportWorkflow $workflow, PassportNotificationService $notifications)
    {
        abort_unless($request->user()->role === 'citizen', 403);
        Gate::authorize('view', $passport);
        $changes = $request->validate($this->extraRules(false) + $this->fileRules());
        $paths = [];
        try {
            DB::transaction(function () use ($request, $passport, $workflow, $notifications, $changes, &$paths) {
                $passport = PassportApplication::whereKey($passport->id)->lockForUpdate()->firstOrFail();
                abort_unless($passport->statusEnum() === Status::NeedsCorrection, 409);
                $fields = $passport->correction_fields ?? [];
                $files = $request->file('files', []);
                if (array_diff($fields, array_keys(array_filter($changes, 'filled'))) || array_diff($passport->correction_documents ?? [], array_keys($files))) {
                    throw ValidationException::withMessages(['correction' => 'اكمل الحقول والمرفقات التي طلبها المراجع.']);
                }
                $this->logChanges($passport, $request, Arr::only($changes, $fields), $passport->correction_note);
                $workflow->attach($passport, $request->user(), Arr::only($files, $passport->correction_documents ?? []), $paths);
                $workflow->transition($passport, Status::Resubmitted, $request->user());
                $notifications->notifyOfficeEmployees($passport, 'passport_resubmitted', 'resubmitted-'.$passport->statusHistory()->count(), 'أعيد تقديم طلب الجواز', $passport->application_number);
            });
        } catch (\Throwable $error) {
            Storage::disk('attachments')->delete($paths);
            throw $error;
        }

        return back();
    }

    public function action(Request $request, PassportApplication $passport, PassportWorkflow $workflow,
        PassportCivilLookupService $civil, PassportNotificationService $notifications, ElectronicCopies $copies)
    {
        $data = $request->validate([
            'action' => ['required', 'in:start,edit,return,review,accept,issue,deliver,no-show,reschedule,reject'],
            'note' => ['nullable', 'required_if:action,edit,return,reject', 'string', 'max:1500'],
            'schedule_id' => ['nullable', 'required_if:action,accept,reschedule', 'integer'],
            'proof_reference' => ['required_if:action,deliver', 'string', 'max:150'],
            'fields' => ['array'], 'fields.*' => [Rule::in(array_keys(PassportApplication::EDITABLE_FIELDS))],
            'documents' => ['array'], 'documents.*' => [Rule::in(array_keys(PassportApplication::DOCUMENT_LABELS))],
            'checklist' => ['array'], 'checklist.*' => ['accepted'],
        ] + $this->extraRules(false));
        $permission = match ($data['action']) {
            'accept', 'reject', 'reschedule', 'no-show' => 'can_approve',
            'issue' => 'can_issue', 'deliver' => 'can_deliver', default => 'can_review',
        };
        $newCopy = null;
        try {
            DB::transaction(function () use ($request, $passport, $workflow, $civil, $notifications, $data, $permission, &$newCopy) {
                $passport = PassportApplication::whereKey($passport->id)->lockForUpdate()->firstOrFail();
                $actor = $request->user();
                Gate::authorize('operate', [$passport, $permission]);
                $status = $passport->statusEnum();
                $note = $data['note'] ?? null;
                switch ($data['action']) {
                    case 'start':
                        $workflow->transition($passport, Status::UnderReview, $actor);

                        return;
                    case 'edit':
                        abort_unless(in_array($status, [Status::UnderReview, Status::Resubmitted], true), 409);
                        $this->logChanges($passport, $request, Arr::only($data, array_keys(PassportApplication::EDITABLE_FIELDS)), $note);

                        return;
                    case 'return':
                        abort_unless(! empty($data['fields']) || ! empty($data['documents']), 422, 'حدد الحقول أو المرفقات المطلوبة.');
                        $passport->forceFill(['correction_fields' => $data['fields'] ?? [], 'correction_documents' => $data['documents'] ?? [],
                            'correction_note' => $note, 'review_checklist' => null, 'document_previewed_at' => null]);
                        $next = Status::NeedsCorrection;
                        break;
                    case 'review':
                        $checks = $civil->verifyForEmployee($passport);
                        abort_unless($checks['civil_record_complete'] && $checks['card_valid'] && ! $checks['has_duplicate_open_request']
                            && ! $checks['has_prior_active_passport'] && ! $checks['travel_restriction'], 422, 'توجد موانع في نتائج التحقق.');
                        $passport->forceFill(['review_checklist' => $data['checklist'] ?? [], 'reviewed_at' => now()]);
                        abort_unless($passport->checklistComplete() && $passport->document_previewed_at
                            && $passport->currentAttachments->every(fn ($file) => $file->attachment?->intact()), 422, 'أكمل التحقق ومعاينة الوثيقة والمرفقات.');
                        $next = Status::Reviewed;
                        break;
                    case 'accept':
                        abort_unless($status === Status::Reviewed, 409);
                        $fee = PassportFeeSetting::where('is_active', true)->whereDate('effective_from', '<=', today())
                            ->latest('effective_from')->latest('id')->firstOrFail();
                        $workflow->reserve($passport, $data['schedule_id'], $actor, false);
                        if (! $passport->serviceRequest->charge()->exists()) {
                            do {
                                $invoiceNumber = (string) random_int(10000000, 99999999);
                            } while (RequestCharge::where('invoice_number', $invoiceNumber)->exists());
                            $passport->serviceRequest->charge()->forceCreate([
                                'user_id' => $passport->applicant_user_id,
                                'government_service_id' => $passport->serviceRequest->government_service_id,
                                'amount' => $fee->amount,
                                'currency' => $fee->currency,
                                'status' => 'due',
                                'invoice_number' => $invoiceNumber,
                                'source_reference' => 'passport_issuance',
                            ]);
                        }
                        $passport->accepted_at = now();
                        $next = Status::AwaitingPayment;
                        break;
                    case 'issue':
                        abort_unless($status === Status::AppointmentConfirmed && $passport->serviceRequest->charge?->status === 'paid'
                            && $passport->payment_status === 'paid', 409);
                        $issuedToken = app(VerificationService::class)->issueToken();
                        $holderSnapshot = is_array($passport->holder_civil_snapshot) ? $passport->holder_civil_snapshot : [];
                        $photoAttachment = $passport->currentAttachments()->where('document_kind', 'personal_photo')->with('attachment')->first()?->attachment;
                        if ($photoAttachment && $photoAttachment->intact()) {
                            $holderSnapshot['identity_card_photo'] = [
                                'attachment_id' => $photoAttachment->id,
                                'sha256' => $photoAttachment->sha256,
                            ];
                        }
                        $holderSnapshot['office_name'] = $passport->office?->name;
                        $document = (new CitizenDocument)->forceFill([
                            'user_id' => $passport->applicant_user_id, 'citizen_service_request_id' => $passport->citizen_service_request_id,
                            'government_service_id' => $passport->serviceRequest->government_service_id, 'document_type' => 'جواز سفر تجريبي',
                            'document_type_code' => 'passport', 'document_number' => 'SIM-PASS-'.Str::ulid(),
                            'status' => 'active', 'issued_by' => $actor->id, 'issued_at' => today(), 'issued_recorded_at' => now(),
                            'expires_at' => today()->addDays((int) data_get($passport->serviceRequest->service?->issuance_rules, 'expiry.validity_days', 2190)),
                            'issuance_rules' => $passport->serviceRequest->service?->issuance_rules ?? [],
                            'holder_snapshot' => $holderSnapshot,
                            'verification_token' => $issuedToken['token'],
                            'verification_token_hash' => $issuedToken['hash'],
                            'workflow_version' => 0,
                        ]);
                        $document->save();
                        $pdfCopy = app(PdfGenerator::class)->generate($document, 'passport', $actor);
                        $newCopy = $pdfCopy->storage_path;
                        $passport->documentRecord()->create(['citizen_document_id' => $document->id, 'passport_number' => $document->document_number,
                            'verification_code' => $issuedToken['token'], 'holder_name' => $passport->holderName(),
                            'holder_snapshot' => $passport->holder_civil_snapshot, 'office_id' => $passport->office_id,
                            'pdf_path' => $pdfCopy->storage_path,
                            'issued_by' => $actor->id, 'issued_at' => now()]);
                        $passport->issued_at = now();
                        $next = Status::Issued;
                        break;
                    case 'deliver':
                        if (trim($data['proof_reference']) !== $passport->application_number) {
                            throw ValidationException::withMessages(['proof_reference' => 'أدخل رقم طلب الجواز المطابق لتأكيد التسليم.']);
                        }
                        $passport->documentRecord()->firstOrFail()->update(['status' => 'delivered', 'delivered_at' => now(), 'delivered_by' => $actor->id]);
                        $passport->appointments()->whereKey($passport->appointment_id)->update(['status' => 'Completed']);
                        $passport->forceFill(['delivered_at' => now(), 'delivered_by' => $actor->id]);
                        $next = Status::Delivered;
                        break;
                    case 'no-show':
                        $appointment = $passport->activeAppointment;
                        abort_unless($appointment && now()->gt($appointment->appointment_date->setTimeFromTimeString($appointment->end_time)), 422);
                        $appointment->update(['status' => 'No Show', 'no_show_marked_at' => now(), 'no_show_marked_by' => $actor->id]);
                        $passport->no_show_at = now();
                        $next = Status::NoShow;
                        break;
                    case 'reschedule':
                        abort_unless($status === Status::NoShow, 409);
                        $workflow->reserve($passport, $data['schedule_id'], $actor, true);
                        $next = Status::AppointmentConfirmed;
                        break;
                    case 'reject':
                        abort_unless(! $passport->paid_at && $status !== Status::AwaitingPayment, 409);
                        $next = Status::Rejected;
                        break;
                }
                $workflow->transition($passport, $next, $actor, $note);
                $notifications->notifyCitizen($passport, $next === Status::AwaitingPayment ? 'passport_invoice' : 'passport_status',
                    'stage-'.$passport->statusHistory()->count(), $next->label(), $note ?: ('طلب الجواز '.$passport->application_number));
            });
        } catch (\Throwable $error) {
            app(DocumentStorageService::class)->discard($newCopy);
            $copies->discard($newCopy);
            throw $error;
        }

        return back();
    }

    public function preview(Request $request, PassportApplication $passport)
    {
        Gate::authorize('view', $passport);
        if ($request->user()->can('operate', [$passport, 'can_review'])) {
            $passport->update(['document_previewed_at' => now(), 'document_previewed_by' => $request->user()->id]);
        } elseif ($request->user()->role === 'citizen') {
            abort_unless($passport->documentRecord, 404);
        }
        $token = $passport->documentRecord?->verification_code ?? hash_hmac('sha256', $passport->application_number, config('app.key'));
        $url = $passport->documentRecord?->citizenDocument?->verification_token
            ? route('documents.verify', ['token' => $passport->documentRecord->citizenDocument->verification_token])
            : route($request->user()->role.'.passport.verify', [$passport, $token]);
        $qr = app(QrCodeService::class)->dataUri($url, 180, 4);
        $view = ['passport' => $passport, 'qr' => $qr];
        if ($request->boolean('pdf')) {
            $citizenDocument = $passport->documentRecord?->citizenDocument;
            if ($citizenDocument && ($storedPdf = app(DocumentVersionService::class)->latestPdf($citizenDocument)?->contents())) {
                return response($storedPdf, 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'attachment; filename="'.$passport->application_number.'.pdf"',
                    'Cache-Control' => 'no-store, private',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }

            $snapshot = is_array($passport->holder_civil_snapshot) ? $passport->holder_civil_snapshot : [];
            $photoAttachment = $passport->currentAttachments()->where('document_kind', 'personal_photo')->with('attachment')->first()?->attachment;
            $photoDataUri = ($photoAttachment && $photoAttachment->intact())
                ? 'data:'.$photoAttachment->mime_type.';base64,'.base64_encode(Storage::disk('attachments')->get($photoAttachment->storage_path))
                : null;
            $template = app(DocumentTemplateManager::class)->resolve('passport');
            $docNum = $passport->documentRecord?->passport_number ?? $passport->application_number;
            $barcodeCode = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $docNum);
            $draftData = [
                'document_type' => 'جواز سفر تجريبي',
                'document_type_code' => 'passport',
                'document_number' => $docNum,
                'issued_at' => $passport->documentRecord?->issued_at?->format('Y/m/d') ?? now()->format('Y/m/d'),
                'expires_at' => $citizenDocument?->expires_at?->format('Y/m/d') ?? now()->addYears(6)->format('Y/m/d'),
                'notice' => 'مسودة معاينة تجريبية — غير صالحة للسفر أو الاستخدام الرسمي',
                'copy_code' => 'SIM-PREVIEW',
                'barcode_code' => $barcodeCode !== '' ? $barcodeCode : ('PASS-'.$passport->id),
                'holder_name' => $passport->holderName(),
                'national_id' => $snapshot['national_id'] ?? null,
                'birth_date' => $snapshot['birth_date'] ?? null,
                'birth_place' => $snapshot['birth_place'] ?? null,
                'gender' => $snapshot['gender'] ?? null,
                'nationality' => $snapshot['nationality'] ?? 'يمني',
                'office_name' => $passport->office?->name ?? 'مكتب الجوازات التجريبي',
                'application_number' => $passport->application_number,
                'issuing_authority' => 'منصة الإصدار الآلي الموحد — قطاع الجوازات (تجريبي)',
                'photo_data_uri' => $photoDataUri,
                'qr_code' => $qr,
            ];
            $pdfBytes = app(PdfRenderer::class)->render(
                view($template->view(), $draftData)->render(),
                $template,
            );

            return response($pdfBytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$passport->application_number.'.pdf"',
                'Cache-Control' => 'no-store, private',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return response()->view('passport.preview', $view)->header('Cache-Control', 'no-store, private');
    }

    public function verifyDocument(Request $request, PassportApplication $passport, string $token)
    {
        Gate::authorize('view', $passport);
        $record = $passport->documentRecord()->with('citizenDocument')->first();
        $issuedCode = $record?->verification_code;
        abort_unless(($issuedCode || $request->user()->role !== 'citizen')
            && hash_equals($issuedCode ?? hash_hmac('sha256', $passport->application_number, config('app.key')), $token), 404);
        if ($record?->citizenDocument && app(VerificationService::class)->stateFor($record->citizenDocument) !== DocumentVerificationState::Valid) {
            abort(404);
        }

        return redirect()->route($request->user()->role.'.passport.show', $passport);
    }

    private function identityRules(): array
    {
        return [
            'passport_holder_type' => ['required', 'in:self,minor'], 'national_id' => ['required', 'string', 'max:20'],
            'guardian_relationship' => ['required_if:passport_holder_type,minor', 'nullable', Rule::in(array_keys(PassportApplication::GUARDIAN_RELATIONSHIPS))],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'minor_national_id' => ['nullable', 'string', 'max:20'], 'minor_birth_record_number' => ['nullable', 'string', 'max:80'],
            'minor_birth_cert_number' => ['nullable', 'string', 'max:80'],
            'minor_birth_cert_issued_at' => ['nullable', 'date', 'before_or_equal:today'],
            'minor_birth_cert_issuer' => ['nullable', 'string', 'max:180'],
            'minor_name' => ['nullable', 'string', 'max:150'], 'minor_birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'minor_birth_place' => ['nullable', 'string', 'max:150'],
        ];
    }

    private function extraRules(bool $required = true): array
    {
        return [
            'occupation' => [$required ? 'required' : 'sometimes', 'string', 'max:150'],
            'education_level' => ['nullable', 'string', 'max:150'], 'employer' => ['nullable', 'string', 'max:180'],
            'current_address' => [$required ? 'required' : 'sometimes', 'string', 'max:300'],
            'address_governorate_id' => ['nullable', 'integer', 'exists:residence_governorates,id'],
            'address_district' => ['nullable', 'string', 'max:150'], 'phone' => [$required ? 'required' : 'sometimes', 'string', 'max:30'],
            'alt_phone' => ['nullable', 'string', 'max:30'], 'email' => ['nullable', 'email', 'max:150'],
            'issuance_reason' => [$required ? 'required' : 'sometimes', Rule::in(array_keys(PassportApplication::ISSUANCE_REASONS))],
            'issuance_reason_other' => ['required_if:issuance_reason,other', 'nullable', 'string', 'max:300'],
        ];
    }

    private function fileRules(): array
    {
        return [
            'files' => ['array:'.implode(',', array_keys(PassportApplication::DOCUMENT_LABELS))],
            'files.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'files.personal_photo' => ['sometimes', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    private function logChanges(PassportApplication $passport, Request $request, array $data, ?string $reason): void
    {
        $changedFields = [];
        foreach ($data as $field => $value) {
            if ((string) $passport->{$field} === (string) $value) {
                continue;
            }
            $passport->corrections()->create(['actor_id' => $request->user()->id, 'actor_type' => $request->user()->role,
                'field_name' => $field, 'field_label' => PassportApplication::EDITABLE_FIELDS[$field],
                'old_value' => $passport->{$field}, 'new_value' => $value, 'reason' => $reason]);
            $passport->{$field} = $value;
            $changedFields[] = $field;
        }
        if ($changedFields !== []) {
            $passport->save();
            app(AuditTrail::class)->record('passport.correction', 'passport_application', $passport->id,
                $request->user(), changes: ['changed_fields' => $changedFields]);
        }
    }
}
