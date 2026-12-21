<?php

namespace App\Http\Controllers;

use App\Models\CitizenAppointment;
use App\Models\CitizenAttachment;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\PassportOfficeEmployee;
use App\Models\RequestCharge;
use App\Services\Workspace\EmployeeWorkspace;
use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function employee(Request $request, EmployeeWorkspace $workspace)
    {
        $user = $request->user();
        $ids = $workspace->serviceIds($user);
        $assigned = CitizenServiceRequest::whereIn('government_service_id', $ids)->where('assigned_to', $user->id)->whereNotIn('status', ['completed', 'rejected'])->with('service')->latest('id')->limit(8)->get();
        $grants = $user->reviewPermissions()->with('service')->get();
        $passportGrantCount = PassportOfficeEmployee::where('user_id', $user->id)
            ->where('is_active', true)
            ->where(fn ($query) => $query->where('can_review', true)->orWhere('can_approve', true)
                ->orWhere('can_issue', true)->orWhere('can_deliver', true)->orWhere('can_view_reports', true))
            ->exists() ? 1 : 0;

        $sectionCounts = $ids === [] ? [] : [
            'requests' => CitizenServiceRequest::whereIn('government_service_id', $ids)
                ->whereNotIn('status', ['completed', 'rejected'])->count(),
            'audit' => CitizenAttachment::whereIn('government_service_id', $ids)
                ->whereNull('reviewed_at')->count(),
            'finance' => RequestCharge::whereIn('government_service_id', $ids)
                ->where('status', 'due')->count(),
            'decisions' => CitizenAppointment::whereHas('application', fn ($q) => $q->whereIn('government_service_id', $ids))
                ->whereIn('status', ['booked', 'confirmed'])->count(),
            'issuance' => CitizenServiceRequest::whereIn('government_service_id', $ids)
                ->where('status', 'approved')->count(),
            'delivery' => CitizenDocument::whereHas('application', fn ($q) => $q->whereIn('government_service_id', $ids))
                ->where('status', 'active')
                ->whereDoesntHave('delivery', fn ($q) => $q->where('status', 'delivered'))->count(),
        ];

        return response()->view('employee.dashboard', compact('assigned', 'grants', 'passportGrantCount', 'sectionCounts') + ['modules' => $workspace->modules($user)])->header('Cache-Control', 'no-store, private');
    }

    public function citizen(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'citizen', 403);

        $applications = $user->serviceRequests();
        $metrics = [
            'إجمالي الطلبات' => (clone $applications)->count(),
            'تحتاج استكمالًا' => (clone $applications)->where('status', 'requires_correction')->count(),
            'وثائق مسجلة' => $user->documents()->count(),
            'مواعيد مفتوحة' => $user->appointments()->whereIn('status', ['booked', 'confirmed'])->count(),
        ];
        $recentApplications = $applications
            ->orderByRaw("CASE WHEN status = 'requires_correction' THEN 0 ELSE 1 END")
            ->latest('id')
            ->limit(5)
            ->get();

        $expiringDocuments = $user->documents()
            ->where('status', 'active')
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<=', today()->addDays(90))
            ->orderBy('expires_at')
            ->get();

        $unreadNotifications = $user->unreadNotifications()->latest()->limit(3)->get();

        return response()->view('citizen.dashboard', compact('metrics', 'recentApplications', 'expiringDocuments', 'unreadNotifications'))->header('Cache-Control', 'no-store, private');
    }
}
