<?php

namespace App\Http\Controllers;

use App\Enums\ServiceRequestStatus;
use App\Models\CitizenServiceRequest;
use App\Models\ReviewDecision;
use App\Services\Notifications\CitizenUpdates;
use App\Services\Oversight\AuditTrail;
use App\Services\Tracking\ApplicationTimeline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'reference' => ['nullable', 'string', 'max:100'],
            'citizen' => ['nullable', 'string', 'max:100'],
            'sector' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'max:50'],
        ]);

        $sectorCodes = match ($filters['sector'] ?? '') {
            'identity' => ['identity-first-issue', 'identity-renewal', 'identity-lost', 'identity-damaged', 'birth-certificate-first-issue', 'death-certificate-first-issue', 'family-record-issuance', 'civil-record-correction'],
            'passports' => ['passport-first-issue', 'passport-renewal', 'passport-lost-replacement'],
            'residency' => ['residency-first-issue', 'residency-renewal'],
            'traffic' => ['license-first-issue', 'license-renewal', 'license-lost-replacement', 'vehicle-registration-renewal', 'vehicle-ownership-transfer', 'traffic-violations-inquiry'],
            'public_security' => ['criminal-clearance-first-issue', 'firearm-license-first-issue', 'airgun-license-loss-damage', 'security-statement-request'],
            default => null,
        };

        $query = CitizenServiceRequest::with(['citizen', 'service', 'charge', 'attachments', 'issuedDocument.delivery'])->latest('id');
        if ($sectorCodes !== null) {
            $query->whereIn('service_code', $sectorCodes);
        }
        if (filled($filters['reference'] ?? null)) {
            $query->where('reference', 'like', '%'.trim($filters['reference']).'%');
        }
        if (filled($filters['citizen'] ?? null)) {
            $term = trim($filters['citizen']);
            $query->whereHas('citizen', fn ($q) => $q->where('name', 'like', '%'.$term.'%')->orWhere('national_id', $term));
        }
        if (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }

        $stats = [
            'إجمالي الطلبات' => CitizenServiceRequest::count(),
            'بانتظار المراجعة' => CitizenServiceRequest::whereIn('status', ['submitted', 'under_review'])->count(),
            'معتمدة / قيد التنفيذ' => CitizenServiceRequest::whereIn('status', ['accepted', 'approved', 'processing'])->count(),
            'مكتملة' => CitizenServiceRequest::where('status', 'completed')->count(),
        ];

        $requests = $query->paginate(15)->withQueryString();

        return response()->view('admin.requests.index', compact('requests', 'filters', 'stats'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function show(string $id, ApplicationTimeline $timelineService): Response
    {
        $application = CitizenServiceRequest::with(['citizen', 'service', 'attachments', 'reviewDecisions.actor', 'issuedDocument.delivery', 'charge', 'deficiencies'])->findOrFail($id);
        $timeline = $timelineService->rows($application, staffView: true);
        $nextAction = $timelineService->nextAction($application);

        return response()->view('admin.requests.show', compact('application', 'timeline', 'nextAction'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function updateStatus(Request $request, string $id, CitizenUpdates $updates): RedirectResponse
    {
        $admin = $request->user();
        $data = $request->validate([
            'action' => ['required', Rule::in(['start_review', 'accept', 'approve', 'requires_correction', 'reject', 'complete'])],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        if (in_array($data['action'], ['requires_correction', 'reject'], true) && blank($data['reason'] ?? null)) {
            return back()->withErrors(['reason' => 'يجب كتابة السبب أو الملاحظة الإدارية عند طلب الاستكمال أو الرفض.']);
        }

        $targetStatus = match ($data['action']) {
            'start_review' => 'under_review',
            'accept' => 'accepted',
            'approve' => 'approved',
            'requires_correction' => 'requires_correction',
            'reject' => 'rejected',
            'complete' => 'completed',
        };

        $application = DB::transaction(function () use ($id, $admin, $data, $targetStatus) {
            $locked = CitizenServiceRequest::whereKey($id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            DB::table('citizen_service_requests')->where('id', $locked->id)->update([
                'status' => $targetStatus,
                'review_version' => ($locked->review_version ?? 0) + 1,
                'updated_at' => now(),
            ]);
            $locked->refresh();

            (new ReviewDecision)->forceFill([
                'citizen_service_request_id' => $locked->id,
                'actor_id' => $admin->id,
                'action' => $data['action'],
                'from_status' => $from,
                'to_status' => $targetStatus,
                'decision_token' => (string) Str::uuid(),
                'command_hash' => hash('sha256', $data['action'].':'.($data['reason'] ?? '')),
                'review_version' => $locked->review_version ?? 0,
                'public_reason' => $data['reason'] ?? null,
                'decided_at' => now(),
            ])->save();

            app(AuditTrail::class)->record(
                'admin.request_status_updated',
                'citizen_service_request',
                $locked->id,
                $admin,
                'success',
                ['from_status' => $from, 'to_status' => $targetStatus]
            );

            return $locked;
        });

        $updates->notify(
            $application->citizen,
            'admin:request:'.$application->id.':'.$targetStatus.':'.($application->review_version ?? 0),
            'request_status_updated',
            'تحديث على حالة الطلب رقم '.$application->reference,
            'تم تحديث حالة طلبك في خدمة ('.$application->service_name.') إلى: '.$application->statusLabel().($data['reason'] ? ' — السبب: '.$data['reason'] : ''),
            $application->id
        );

        return redirect()->route('admin.requests.show', $application->id)->with('status', 'تم تحديث حالة الطلب وإرسال إشعار للمواطن وتسجيل الحدث.');
    }
}
