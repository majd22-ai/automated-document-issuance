<?php

namespace App\Http\Controllers;

use App\Models\GovernmentService;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use App\Services\DemoCivilRegistry\AuditLogger;
use App\Services\Oversight\AccountSearchSuggestions;
use App\Services\Registration\ActivationRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReviewPermissionController extends Controller
{
    public function index(Request $request, AccountSearchSuggestions $suggestions)
    {
        abort_unless($request->user()->role === 'admin' && $request->user()->is_active, 403);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'emp_page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $search = Str::squish((string) ($filters['search'] ?? ''));

        $employeeColumns = ['id', 'name'];
        if ($request->user()->can('manageDemoCivilRegistry', User::class)) {
            $employeeColumns[] = 'can_access_demo_civil_registry';
        }
        $searchableColumns = ['name', 'username', 'email', 'employee_number'];

        $employeesQuery = User::where('role', 'employee')->where('is_active', true)->orderBy('id');
        $suggestions->applyFilter($employeesQuery, $search, $searchableColumns);
        $employees = $employeesQuery->select($employeeColumns)->paginate(12, ['*'], 'emp_page')->withQueryString();

        $services = GovernmentService::orderBy('id')->get(['id', 'name']);
        $permissionsQuery = ServiceReviewPermission::with(['employee', 'service'])->latest('id');
        if ($search !== '') {
            $permissionsQuery->whereHas('employee', fn ($q) => $suggestions->applyFilter($q, $search, $searchableColumns));
        }
        $permissions = $permissionsQuery->paginate(20)->withQueryString();

        return response()->view('admin.review-permissions', compact('employees', 'services', 'permissions', 'search'))->header('Cache-Control', 'no-store, private');
    }

    public function save(Request $request, User $user)
    {
        abort_unless($request->user()->role === 'admin' && $request->user()->is_active, 403);
        $data = $request->validate(['government_service_id' => ['required', 'integer', 'exists:government_services,id'], 'can_review' => ['required', 'boolean'], 'can_approve' => ['required', 'boolean'], 'can_assign' => ['sometimes', 'boolean'], 'can_issue' => ['sometimes', 'boolean'], 'can_deliver' => ['sometimes', 'boolean'], 'can_verify' => ['sometimes', 'boolean'], 'can_activate' => ['sometimes', 'boolean'], 'can_manage_finance' => ['sometimes', 'boolean'], 'can_manage_medical' => ['sometimes', 'boolean'], 'can_manage_tests' => ['sometimes', 'boolean']]);
        DB::transaction(function () use ($request, $user, $data) {
            $service = GovernmentService::whereKey($data['government_service_id'])->lockForUpdate()->firstOrFail();
            if ((($data['can_manage_medical'] ?? false) || ($data['can_manage_tests'] ?? false)) && $service->document_type !== 'driving_license') {
                throw ValidationException::withMessages(['can_manage_medical' => 'صلاحيات الفحص والاختبار تقتصر على خدمات رخص القيادة.']);
            }
            if (($data['can_activate'] ?? false) && $service->code !== 'identity-first-issue') {
                throw ValidationException::withMessages(['can_activate' => 'صلاحية تفعيل المواطن تمنح ضمن خدمة إصدار البطاقة لأول مرة فقط.']);
            }
            abort_unless($request->user()->fresh()?->role === 'admin' && $request->user()->fresh()?->is_active, 403);
            $target = $user->fresh();
            abort_unless($target->role === 'employee' && $target->is_active, 422, 'الصلاحية لموظف نشط فقط.');
            $permission = ServiceReviewPermission::where('user_id', $target->id)->where('government_service_id', $data['government_service_id'])->first() ?? new ServiceReviewPermission;
            $hadActivation = (bool) $permission->can_activate;
            $permission->forceFill(array_merge($data, ['user_id' => $target->id, 'granted_by' => $request->user()->id]))->save();
            if (! $hadActivation && $permission->can_activate) {
                app(ActivationRequests::class)->permissionGranted($target);
            }
            DB::afterCommit(function () use ($permission, $request) {
                try {
                    Log::info('review_permissions_changed', ['permission_id' => $permission->id, 'actor_id' => $request->user()->id]);
                } catch (\Throwable) {
                }
            });
        });

        return redirect()->route('admin.review-permissions.index')->with('status', 'تم تحديث صلاحيات الخدمة للموظف. لا تمنح الصلاحيات تلقائيًا لبقية الموظفين.');
    }

    public function updateDemoRegistryAccess(Request $request, User $user, AuditLogger $audit)
    {
        Gate::authorize('manageDemoCivilRegistry', User::class);
        $data = $request->validate(['can_access_demo_civil_registry' => ['required', 'boolean']]);
        $target = $user->fresh();
        abort_unless($target && $target->role === 'employee' && $target->is_active, 422, 'الوصول يُمنح لموظف نشط فقط.');
        $target->forceFill(['can_access_demo_civil_registry' => $request->boolean('can_access_demo_civil_registry')])->save();
        $audit->record($request, 'registry.access.'.($target->can_access_demo_civil_registry ? 'grant' : 'revoke'), metadata: ['target_user_id' => $target->id, 'target_role' => $target->role]);
        Log::info('demo_civil_registry_access_changed', ['actor_id' => $request->user()->id, 'employee_id' => $target->id, 'granted' => $target->can_access_demo_civil_registry]);

        return redirect()->route('admin.review-permissions.index')->with('status', 'تم تحديث صلاحية السجل المدني التجريبي مستقلاً عن صلاحيات الخدمات.');
    }
}
