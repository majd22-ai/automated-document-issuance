<?php

namespace App\Http\Controllers;

use App\Models\CitizenServiceRequest;
use App\Models\DrivingLicenseTestAttempt;
use App\Services\Notifications\CitizenUpdates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DrivingLicenseTestController extends Controller
{
    public function store(Request $request, string $id, CitizenUpdates $updates)
    {
        $application = CitizenServiceRequest::findOrFail($id);
        Gate::authorize('recordOperations', $application);
        abort_unless($request->user()->role === 'employee' && $application->service_code === 'license-first-issue', 404);
        abort_unless($request->user()->canReviewService($application->government_service_id, 'can_manage_tests'), 403);

        $input = $request->validate([
            'test_type' => ['required', Rule::in(['theory', 'practical'])],
            'result' => ['required', Rule::in(['passed', 'failed', 'deferred'])],
            'tested_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'scores' => ['nullable', 'array'],
            'scores.*' => ['required', Rule::in(['جيد', 'جيد جدًا', 'ممتاز', 'ناجح', 'راسب'])],
            'vehicle_details' => ['sometimes', 'array:vehicle_type,make,model,plate_reference'],
            'vehicle_details.vehicle_type' => ['nullable', 'string', 'max:80'],
            'vehicle_details.make' => ['nullable', 'string', 'max:80'],
            'vehicle_details.model' => ['nullable', 'string', 'max:80'],
            'vehicle_details.plate_reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $allowedScores = $input['test_type'] === 'theory'
            ? ['traffic_rules', 'traffic_signs', 'vehicle_mechanics', 'first_aid']
            : ['driving_skills', 'signals', 'road_safety', 'vehicle_control'];
        if (array_diff(array_keys($input['scores'] ?? []), $allowedScores)) {
            throw ValidationException::withMessages(['scores' => 'تحتوي التقييمات على بنود غير معروفة لهذا الاختبار.']);
        }
        if (! in_array($application->status, ['accepted', 'processing', 'approved'], true)) {
            throw ValidationException::withMessages(['test_type' => 'لا يمكن تسجيل الاختبار قبل القبول الأولي للطلب.']);
        }

        if (array_diff($allowedScores, array_keys($input['scores'] ?? []))) {
            throw ValidationException::withMessages(['scores' => 'أكمل تقييم جميع بنود الاختبار قبل حفظ النتيجة.']);
        }
        if ($input['test_type'] === 'theory' && ! empty($input['vehicle_details'])) {
            throw ValidationException::withMessages(['vehicle_details' => 'بيانات المركبة ترفق مع الاختبار العملي فقط.']);
        }

        $attempt = DB::transaction(function () use ($application, $input, $request) {
            $locked = CitizenServiceRequest::whereKey($application->id)->lockForUpdate()->firstOrFail();
            $number = (int) $locked->drivingTestAttempts()->where('test_type', $input['test_type'])->max('attempt_number') + 1;

            $attempt = new DrivingLicenseTestAttempt;
            $attempt->forceFill([
                'citizen_service_request_id' => $locked->id,
                'user_id' => $locked->user_id,
                'government_service_id' => $locked->government_service_id,
                'test_type' => $input['test_type'],
                'attempt_number' => $number,
                'result' => $input['result'],
                'tested_at' => $input['tested_at'],
                'scores' => $input['scores'] ?? [],
                'vehicle_details' => $input['vehicle_details'] ?? null,
                'notes' => $input['notes'] ?? null,
                'recorded_by' => $request->user()->id,
            ])->save();

            return $attempt;
        }, 3);

        $label = $input['test_type'] === 'theory' ? 'النظري' : 'العملي';
        $updates->notify($application->citizen, 'driving-test:'.$attempt->id, 'driving_test_result', 'ظهرت نتيجة الاختبار '.$label,
            'سُجلت نتيجة المحاولة رقم '.$attempt->attempt_number.' في طلب رخصة القيادة. راجع تفاصيل الطلب لمتابعة النتيجة.', $application->id);

        return back()->with('status', 'تم حفظ نتيجة الاختبار مع الاحتفاظ بسجل المحاولات السابقة.');
    }
}
