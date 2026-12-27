<?php

namespace App\Http\Controllers;

use App\Enums\DocumentVerificationState;
use App\Models\BirthCertificate;
use App\Models\BirthCertificateDraft;
use App\Models\BirthCertificateWitness;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\User;
use App\Services\BirthCertificate\BirthCertificateWitnessService;
use App\Services\BirthCertificate\FamilyRepresentativeLookup;
use App\Services\BirthCertificate\ParentCivilLookup;
use App\Services\Oversight\AuditTrail;
use App\Services\Pdf\VerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BirthCertificateController extends Controller
{
    public function lookupParent(Request $request, ParentCivilLookup $lookup)
    {
        $validated = $request->validate([
            'role' => ['required', 'in:father,mother'],
            'national_id' => ['required', 'string', 'max:50'],
        ], [
            'role.required' => 'حدد نوع القرابة (الأب أو الأم).',
            'role.in' => 'نوع القرابة غير صالح.',
            'national_id.required' => 'أدخل الرقم الوطني للتحقق.',
        ]);

        $record = $lookup->lookup($validated['role'], $validated['national_id']);

        return response()->json([
            'parent' => [
                'role' => $record['role'],
                'national_id' => $record['national_id'],
                'name' => $record['name'],
                'birth_date' => $record['birth_date'],
                'birth_place' => $record['birth_place'],
                'nationality' => $record['nationality'],
                'card_status' => $record['card_status'],
            ],
            'source' => $record['source'],
        ])->header('Cache-Control', 'no-store, private');
    }

    public function lookupRepresentative(Request $request, FamilyRepresentativeLookup $representatives)
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'citizen' && $user->is_active, 403);
        abort_unless($user->mock_person_id, 422, 'الحساب غير مرتبط بسجل مدني.');

        $validated = $request->validate([
            'role' => ['required', Rule::in(FamilyRepresentativeLookup::ALLOWED_ROLES)],
            'national_id' => ['required', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:20'],
        ], [
            'role.required' => 'حدد صلة القرابة (أب، أم، أخ، أو أخت).',
            'role.in' => 'صلة القرابة غير صالحة.',
            'national_id.required' => 'أدخل الرقم الوطني لفرد الأسرة للتحقق.',
        ]);

        $record = $representatives->lookupForApplicant(
            (int) $user->mock_person_id,
            $validated['role'],
            $validated['national_id'],
            $validated['phone'] ?? null
        );

        return response()->json([
            'representative' => [
                'role' => $record['role'],
                'national_id' => $record['national_id'],
                'name' => $record['name'],
                'card_status' => $record['card_status'],
                'phone_verified' => (bool) ($record['phone_verified'] ?? false),
            ],
            'source' => $record['source'],
        ])->header('Cache-Control', 'no-store, private');
    }

    public function lookupWitness(Request $request, BirthCertificateWitnessService $witnesses)
    {
        $validated = $request->validate([
            'national_id' => ['required', 'string', 'max:50'],
            'exclude_person_ids' => ['sometimes', 'array'],
            'exclude_person_ids.*' => ['integer', 'min:1'],
        ], [
            'national_id.required' => 'أدخل الرقم الوطني للشاهد للتحقق.',
        ]);

        $record = $witnesses->lookupByNationalId(
            $request->user(),
            $validated['national_id'],
            $validated['exclude_person_ids'] ?? []
        );

        return response()->json([
            'witness' => $record,
            'source' => 'local_simulation',
        ])->header('Cache-Control', 'no-store, private');
    }

    public function storeWitness(Request $request, BirthCertificateWitnessService $witnesses)
    {
        $service = GovernmentService::where('code', 'birth-certificate-first-issue')->firstOrFail();
        abort_unless($service->is_active && $service->rules_approved, 404);

        $validated = $request->validate([
            'position' => ['required', 'integer', 'in:1,2'],
            'national_id' => ['required', 'string', 'max:50'],
            'name' => ['nullable', 'string', 'max:200'],
            'document_number' => ['nullable', 'string', 'max:100'],
            'issued_at' => ['nullable', 'date_format:Y-m-d'],
            'selfie' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'selfie.required' => 'صورة الشاهد الشخصية (سيلفي) مطلوبة.',
            'selfie.image' => 'ملف صورة الشاهد يجب أن يكون صورة صالحة.',
            'selfie.mimes' => 'يجب أن تكون صورة الشاهد بصيغة JPG أو PNG.',
            'selfie.max' => 'حجم صورة الشاهد يجب ألا يتجاوز 2 ميجابايت.',
        ]);

        $draft = BirthCertificateDraft::where('user_id', $request->user()->id)
            ->where('government_service_id', $service->id)
            ->first();
        if (! $draft) {
            $draft = new BirthCertificateDraft;
            $draft->id = (string) Str::uuid();
            $draft->user_id = $request->user()->id;
            $draft->government_service_id = $service->id;
            $draft->payload = ['data' => [], 'notes' => null, 'parent_snapshots' => []];
            $draft->save();
        }

        $witness = $witnesses->saveWitness(
            $request->user(),
            $draft,
            (int) $validated['position'],
            $validated['national_id'],
            [
                'name' => $validated['name'] ?? null,
                'document_number' => $validated['document_number'] ?? null,
                'issued_at' => $validated['issued_at'] ?? null,
            ],
            $request->file('selfie')
        );

        return response()->json([
            'witness' => [
                'id' => $witness->id,
                'position' => $witness->position,
                'national_id' => $witness->national_id,
                'name' => $witness->name,
                'document_type' => $witness->document_type,
                'document_number' => $witness->document_number,
                'issued_place' => $witness->issued_place,
                'issued_at' => $witness->issued_at?->format('Y-m-d'),
                'phone' => $witness->phone,
                'selfie_url' => route('citizen.birth-certificates.witnesses.selfie', $witness),
            ],
        ], 201)->header('Cache-Control', 'no-store, private');
    }

    public function witnessSelfie(Request $request, BirthCertificateWitness $witness)
    {
        abort_unless((int) $witness->user_id === (int) $request->user()->id, 403);
        abort_unless($witness->selfieIntact(), 404);

        return Storage::disk('attachments')->response(
            $witness->selfie_path,
            'birth-witness-selfie.'.($witness->selfie_mime === 'image/png' ? 'png' : 'jpg'),
            [
                'Cache-Control' => 'no-store, private',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function employeeWitnessSelfie(Request $request, BirthCertificateWitness $witness)
    {
        abort_unless($witness->application, 404);
        Gate::authorize('viewReview', $witness->application);
        abort_unless($witness->selfieIntact(), 404);

        return Storage::disk('attachments')->response(
            $witness->selfie_path,
            'birth-witness-selfie.'.($witness->selfie_mime === 'image/png' ? 'png' : 'jpg'),
            [
                'Cache-Control' => 'no-store, private',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function saveDraft(Request $request, ParentCivilLookup $lookup)
    {
        $service = GovernmentService::where('code', 'birth-certificate-first-issue')->firstOrFail();
        abort_unless($service->is_active && $service->rules_approved, 404);
        $validated = $request->validate([
            'data' => ['sometimes', 'array:child_name,child_gender,birth_date,birth_place,father_name,father_national_id,mother_name,mother_national_id,birth_record_number,hospital_name,birth_record_date'],
            'data.child_name' => ['nullable', 'string', 'max:200'],
            'data.child_gender' => ['nullable', Rule::in(['ذكر', 'أنثى'])],
            'data.birth_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'data.birth_place' => ['nullable', 'string', 'max:200'],
            'data.father_name' => ['nullable', 'string', 'max:200'],
            'data.father_national_id' => ['nullable', 'string', 'max:50'],
            'data.mother_name' => ['nullable', 'string', 'max:200'],
            'data.mother_national_id' => ['nullable', 'string', 'max:50'],
            'data.birth_record_number' => ['nullable', 'string', 'max:100'],
            'data.hospital_name' => ['nullable', 'string', 'max:200'],
            'data.birth_record_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $data = $validated['data'] ?? [];
        $parentSnapshots = [];
        if ($lookup->shouldEnforce() && (filled($data['father_national_id'] ?? null) || filled($data['mother_national_id'] ?? null))) {
            $verified = $lookup->enforceAuthoritativeParents($data);
            $data = $verified['data'];
            $parentSnapshots = $verified['parent_snapshots'];
        }
        $draft = BirthCertificateDraft::where('user_id', $request->user()->id)
            ->where('government_service_id', $service->id)->first() ?? new BirthCertificateDraft;
        $draft->user_id = $request->user()->id;
        $draft->government_service_id = $service->id;
        $draft->id ??= (string) Str::uuid();
        $draft->payload = [
            'data' => $data,
            'notes' => $validated['notes'] ?? null,
            'parent_snapshots' => $parentSnapshots,
        ];
        $draft->save();

        return redirect()->route('citizen.applications.create', ['service' => $service->code])
            ->with('status', 'تم حفظ مسودة طلب شهادة الميلاد بأمان، ولم يُقدَّم الطلب بعد.');
    }

    public function showPublic(string $token)
    {
        abort_unless(preg_match('/^[a-f0-9]{64}$/D', $token), 404);
        $certificate = BirthCertificate::where('verification_token_hash', hash('sha256', $token))->with('document')->first();
        abort_unless($certificate && hash_equals($certificate->verification_token, $token), 404);
        if ($certificate->document && app(VerificationService::class)->stateFor($certificate->document) !== DocumentVerificationState::Valid) {
            abort(404);
        }

        return response()->view('public.birth-certificates.verify', compact('certificate'))
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('X-Content-Type-Options', 'nosniff');
    }

    public function download(Request $request, string $id)
    {
        $document = $request->user()->role === 'citizen'
            ? $request->user()->documents()->where('document_type_code', 'birth_certificate')->findOrFail($id)
            : CitizenDocument::where('document_type_code', 'birth_certificate')->findOrFail($id);
        Gate::authorize('download', $document);
        $certificate = $document->birthCertificate;
        abort_unless($certificate, 404);
        $contents = $certificate->pdfContents();
        abort_if($contents === null, 409, 'ملف الشهادة غير متاح أو تعذر التحقق من سلامته.');

        return response($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="birth-certificate-'.$certificate->certificate_number.'.pdf"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    /**
     * استكمال البيانات الإدارية لواقعـة الميلاد من الموظف المخوّل فقط بعد القبول والدفع وحجز الموعد.
     */
    public function completeAdministrativeData(Request $request, CitizenServiceRequest $application, AuditTrail $audit)
    {
        $actor = $request->user();
        abort_unless($actor?->is_active && $actor->role === 'employee', 403);
        abort_unless($application->service_code === 'birth-certificate-first-issue', 404);
        abort_unless($actor->canReviewService($application->government_service_id, 'can_review'), 403);

        $allowedInputKeys = ['_token', '_method', 'expected_version', 'birth_record_number', 'hospital_name', 'birth_record_date'];
        $extraKeys = array_values(array_diff(array_keys($request->all()), $allowedInputKeys));
        if ($extraKeys !== []) {
            throw ValidationException::withMessages([
                'fields' => 'تم إرسال حقول غير مسموح بتعديلها في مرحلة استكمال البيانات الإدارية.',
            ]);
        }

        $validated = $request->validate([
            'expected_version' => ['required', 'integer', 'min:0'],
            'birth_record_number' => ['required', 'string', 'max:100'],
            'hospital_name' => ['nullable', 'string', 'max:200'],
            'birth_record_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], [
            'expected_version.required' => 'رقم إصدار السجل مطلوب لمنع الكتابة فوق تعديل متزامن.',
            'birth_record_number.required' => 'رقم واقعة الميلاد / القيد مطلوب.',
            'birth_record_number.max' => 'رقم واقعة الميلاد يجب ألا يتجاوز 100 حرف.',
            'hospital_name.max' => 'اسم المستشفى أو المركز الصحي يجب ألا يتجاوز 200 حرف.',
            'birth_record_date.date_format' => 'تاريخ تسجيل واقعة الميلاد يجب أن يكون بصيغة YYYY-MM-DD.',
            'birth_record_date.before_or_equal' => 'تاريخ تسجيل واقعة الميلاد لا يمكن أن يكون في المستقبل.',
        ]);

        $adminFields = ['birth_record_number', 'hospital_name', 'birth_record_date'];

        $updated = DB::transaction(function () use ($actor, $application, $validated, $adminFields, $audit) {
            User::whereKey($application->user_id)->lockForUpdate()->firstOrFail();
            $service = GovernmentService::whereKey($application->government_service_id)->lockForUpdate()->firstOrFail();
            $locked = CitizenServiceRequest::whereKey($application->id)->lockForUpdate()->firstOrFail();

            $freshActor = $actor->fresh();
            abort_unless($freshActor?->is_active && $freshActor->role === 'employee', 403);
            abort_unless($locked->service_code === 'birth-certificate-first-issue', 404);
            abort_unless($freshActor->canReviewService($service->id, 'can_review'), 403);

            if (! in_array($locked->status, ['accepted', 'approved'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'لا يمكن استكمال البيانات الإدارية إلا بعد قبول الطلب.',
                ]);
            }

            if (! $locked->charge()->where('status', 'paid')->exists()) {
                throw ValidationException::withMessages([
                    'charge' => 'لا يمكن استكمال البيانات الإدارية قبل سداد رسوم الخدمة.',
                ]);
            }

            if (! $locked->appointments()->whereIn('status', ['booked', 'confirmed'])->exists()) {
                throw ValidationException::withMessages([
                    'appointment' => 'لا يمكن استكمال البيانات الإدارية قبل وجود موعد نشط محجوز للطلب.',
                ]);
            }

            if (BirthCertificate::where('citizen_service_request_id', $locked->id)->exists() || $locked->issuedDocument()->exists()) {
                abort(409, 'تم إقفال البيانات الإدارية بعد إصدار الوثيقة ولا يمكن تعديلها.');
            }

            if ((int) $locked->review_version !== (int) $validated['expected_version']) {
                abort(409, 'تم تعديل هذا الطلب من جلسة أخرى؛ حدّث الصفحة وأعد المحاولة.');
            }

            $data = is_array($locked->request_data) ? $locked->request_data : [];
            $before = [];
            $after = [];
            $changed = [];
            $updates = [];

            foreach ($adminFields as $field) {
                $oldVal = $data[$field] ?? null;
                $rawNew = $validated[$field] ?? null;
                $newVal = is_string($rawNew) ? (trim($rawNew) === '' ? null : trim($rawNew)) : $rawNew;
                if ($oldVal !== $newVal) {
                    $before[$field] = $oldVal;
                    $after[$field] = $newVal;
                    $changed[] = $field;
                    $updates[$field] = $newVal;
                }
            }

            if ($changed !== []) {
                $locked->saveBirthCertificateAdministrativeData($updates);

                $audit->record(
                    'birth_certificate.administrative_completed',
                    'citizen_service_request',
                    $locked->id,
                    $freshActor,
                    changes: [
                        'changed_fields' => $changed,
                        'from' => $before,
                        'to' => $after,
                    ]
                );
            }

            return $locked;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'تم حفظ البيانات الإدارية لواقعة الميلاد بنجاح.',
                'review_version' => $updated->review_version,
                'administrative_data' => [
                    'birth_record_number' => $updated->request_data['birth_record_number'] ?? null,
                    'hospital_name' => $updated->request_data['hospital_name'] ?? null,
                    'birth_record_date' => $updated->request_data['birth_record_date'] ?? null,
                ],
            ]);
        }

        return redirect()->route('employee.applications.review', $updated->id)
            ->with('status', 'تم حفظ البيانات الإدارية لواقعة الميلاد بنجاح.');
    }
}
