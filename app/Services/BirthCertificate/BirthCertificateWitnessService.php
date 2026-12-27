<?php

namespace App\Services\BirthCertificate;

use App\Models\BirthCertificateDraft;
use App\Models\BirthCertificateWitness;
use App\Models\User;
use App\Services\Attachments\ValidateAttachmentFile;
use App\Services\Registration\MockCivilSystems;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BirthCertificateWitnessService
{
    public function __construct(private ValidateAttachmentFile $fileValidator) {}

    /**
     * Look up and validate witness eligibility strictly on the server.
     * Reuses the same eligibility criteria as MockCivilSystems::witnessDocument() & InitialIdentityReview.
     *
     * @param  list<int>  $excludePersonIds
     * @return array{
     *   person_id: int,
     *   national_id: string,
     *   name: string,
     *   phone: ?string,
     *   document_type: string,
     *   document_number: string,
     *   issued_place: ?string,
     *   issued_at: string
     * }
     */
    public function lookupByNationalId(User $citizen, string $nationalId, array $excludePersonIds = []): array
    {
        abort_unless(MockCivilSystems::enabled(), 404);
        $nationalId = trim($nationalId);

        if ($nationalId === '' || ! preg_match('/^[0-9]{5,20}$/D', $nationalId)) {
            throw ValidationException::withMessages([
                'national_id' => 'أدخل الرقم الوطني للشاهد بشكل صحيح (من 5 إلى 20 رقمًا).',
            ]);
        }

        $person = DB::table('mock_civil_persons')->where('national_id', $nationalId)->first();
        if (! $person) {
            throw ValidationException::withMessages([
                'national_id' => 'لم يتم العثور على سجل شاهد مطابق لهذا الرقم الوطني في السجل المدني.',
            ]);
        }

        if (! (bool) $person->complete) {
            throw ValidationException::withMessages([
                'national_id' => 'سجل الشاهد غير مكتمل في السجل المدني ولا يمكن اعتماده.',
            ]);
        }

        // Prevent applicant from selecting themselves as a witness
        if (($citizen->mock_person_id && (int) $person->id === (int) $citizen->mock_person_id)
            || (filled($citizen->national_id) && (string) $citizen->national_id === (string) $person->national_id)) {
            throw ValidationException::withMessages([
                'national_id' => 'لا يمكن لصاحب الطلب أن يكون شاهدًا على طلبه.',
            ]);
        }

        // Prevent duplicate witness
        if (in_array((int) $person->id, array_map('intval', $excludePersonIds), true)) {
            throw ValidationException::withMessages([
                'national_id' => 'لا يمكن تكرار نفس الشخص كشاهد أكثر من مرة.',
            ]);
        }

        $document = DB::table('mock_civil_documents')
            ->where('person_id', $person->id)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        if (! $document) {
            throw ValidationException::withMessages([
                'national_id' => 'لا توجد وثيقة هوية نشطة للشاهد في السجل المدني.',
            ]);
        }

        if (! $document->issued_at || (string) $document->issued_at > now()->toDateString()) {
            throw ValidationException::withMessages([
                'national_id' => 'تاريخ إصدار وثيقة الشاهد غير صالح أو في المستقبل.',
            ]);
        }

        return [
            'person_id' => (int) $person->id,
            'national_id' => (string) $person->national_id,
            'name' => (string) $person->name,
            'phone' => $person->phone ? (string) $person->phone : null,
            'document_type' => (string) $document->document_type,
            'document_number' => (string) $document->document_number,
            'issued_place' => $document->issued_place ? (string) $document->issued_place : null,
            'issued_at' => (string) $document->issued_at,
        ];
    }

    /**
     * Validate, store witness selfie privately, and persist an authoritative witness snapshot.
     */
    public function saveWitness(
        User $citizen,
        BirthCertificateDraft $draft,
        int $position,
        string $nationalId,
        array $submittedFields,
        UploadedFile $selfie
    ): BirthCertificateWitness {
        abort_unless((int) $draft->user_id === (int) $citizen->id, 403);
        if (! in_array($position, [1, 2], true)) {
            throw ValidationException::withMessages(['position' => 'رقم ترتيب الشاهد غير صالح.']);
        }

        $otherPersonIds = BirthCertificateWitness::where('birth_certificate_draft_id', $draft->id)
            ->where('position', '!=', $position)
            ->pluck('person_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $record = $this->lookupByNationalId($citizen, $nationalId, $otherPersonIds);

        // Verify submitted identity fields match the authoritative document when provided
        foreach (['name' => 'اسم الشاهد', 'document_number' => 'رقم الوثيقة', 'issued_at' => 'تاريخ الإصدار'] as $key => $label) {
            if (filled($submittedFields[$key] ?? null) && $this->normalize((string) $submittedFields[$key]) !== $this->normalize((string) $record[$key])) {
                throw ValidationException::withMessages([
                    $key => "قيمة «{$label}» لا تطابق الوثيقة الرسمية للشاهد في السجل المدني.",
                ]);
            }
        }

        $metadata = $this->fileValidator->inspect($selfie, [
            'max_kb' => 2048,
            'allowed_mime_types' => ['image/jpeg', 'image/png'],
        ]);

        $newPath = null;
        $oldPath = null;

        try {
            return DB::transaction(function () use ($citizen, $draft, $position, $record, $metadata, $selfie, &$newPath, &$oldPath): BirthCertificateWitness {
                $existing = BirthCertificateWitness::where('birth_certificate_draft_id', $draft->id)
                    ->where('position', $position)
                    ->lockForUpdate()
                    ->first();

                $oldPath = $existing?->selfie_path;
                $newPath = 'birth-witness-selfies/'.Str::uuid().'.'.$metadata['extension'];

                $stream = fopen($selfie->getPathname(), 'rb');
                try {
                    if (! Storage::disk('attachments')->put($newPath, $stream, ['visibility' => 'private'])) {
                        throw new \RuntimeException('Failed to store birth-certificate witness selfie.');
                    }
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }

                $witness = $existing ?? new BirthCertificateWitness;
                $witness->forceFill([
                    'birth_certificate_draft_id' => $draft->id,
                    'user_id' => $citizen->id,
                    'position' => $position,
                    'person_id' => $record['person_id'],
                    'national_id' => $record['national_id'],
                    'name' => $record['name'],
                    'document_type' => $record['document_type'],
                    'document_number' => $record['document_number'],
                    'issued_place' => $record['issued_place'],
                    'issued_at' => $record['issued_at'],
                    'phone' => $record['phone'],
                    'selfie_path' => $newPath,
                    'selfie_mime' => $metadata['mime_type'],
                    'selfie_sha256' => $metadata['sha256'],
                    'selfie_size' => $metadata['size'],
                    'verified_at' => now(),
                ]);

                if (! $witness->selfieIntact()) {
                    throw new \RuntimeException('Stored witness selfie integrity check failed.');
                }

                $witness->save();

                DB::afterCommit(function () use ($oldPath) {
                    if ($oldPath && preg_match('~^birth-witness-selfies/[a-f0-9-]{36}\.(jpg|png)$~D', $oldPath)) {
                        Storage::disk('attachments')->delete($oldPath);
                    }
                });

                return $witness;
            });
        } catch (\Throwable $exception) {
            if ($newPath) {
                Storage::disk('attachments')->delete($newPath);
            }
            throw $exception;
        }
    }

    private function normalize(string $value): string
    {
        $value = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $value) ?? $value;
        $value = str_replace(['أ', 'إ', 'آ', 'ٱ', 'ى', 'ة'], ['ا', 'ا', 'ا', 'ا', 'ي', 'ه'], $value);
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);

        return mb_strtolower($value, 'UTF-8');
    }
}
