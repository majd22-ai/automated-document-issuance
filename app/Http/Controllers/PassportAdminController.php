<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\MockWalletPayment;
use App\Models\PassportApplication;
use App\Models\PassportFeeSetting;
use App\Models\PassportOffice;
use App\Models\PassportOfficeEmployee;
use App\Models\ResidenceGovernorate;
use App\Models\User;
use App\Services\Oversight\AuditTrail;
use App\Services\Registration\MockCivilSystems;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PassportAdminController extends Controller
{
    public const PERMISSIONS = [
        'can_review' => 'المراجعة', 'can_approve' => 'الاعتماد', 'can_issue' => 'الإصدار',
        'can_deliver' => 'التسليم', 'can_view_reports' => 'التقارير',
    ];

    public function index(Request $request)
    {
        $this->authorizeAdmin($request);
        $offices = PassportOffice::with('governorate')->withCount('applications')->orderBy('name')->get();
        $office = $request->filled('office') ? $offices->firstWhere('id', $request->integer('office')) : $offices->first();
        $governorates = ResidenceGovernorate::orderBy('name')->get();
        $employees = User::where('role', 'employee')->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $members = $office ? $office->employees()->with('employee')->get() : collect();
        $schedules = $office ? $office->schedules()->whereDate('schedule_date', '>=', today())->orderBy('schedule_date')->orderBy('start_time')->paginate(14)->withQueryString() : null;
        $fees = PassportFeeSetting::latest('effective_from')->latest('id')->limit(12)->get();
        $states = PassportApplication::when($office, fn ($query) => $query->where('office_id', $office->id))
            ->select('application_status', DB::raw('COUNT(*) as total'))->groupBy('application_status')->pluck('total', 'application_status');
        $invoices = PassportApplication::when($office, fn ($query) => $query->where('office_id', $office->id))
            ->whereHas('serviceRequest.charge')->with('serviceRequest.charge')->latest('id')->limit(15)->get();

        $totalApplications = $states->sum();
        $officeStats = [
            'total_offices' => $offices->count(),
            'active_offices' => $offices->where('is_active', true)->count(),
            'accepting_offices' => $offices->where('is_active', true)->where('accepts_new_issuance', true)->count(),
            'active_employees' => PassportOfficeEmployee::where('is_active', true)->distinct('user_id')->count('user_id'),
        ];

        $failedPayments = MockWalletPayment::whereIn('status', ['FAILED', 'EXPIRED'])
            ->whereHas('application', fn ($q) => $q->where('service_code', 'passport-first-issue'))
            ->with('application.passportApplication')
            ->latest('id')
            ->limit(15)
            ->get();

        $auditLogs = AuditEvent::where(function ($q) {
            $q->where('event', 'like', 'passport.%')
                ->orWhere('subject_type', 'like', '%Passport%');
        })->with('actor')->latest('occurred_at')->latest('id')->limit(20)->get();

        return response()->view('passport.manage', compact(
            'offices', 'office', 'governorates', 'employees', 'members', 'schedules', 'fees',
            'states', 'invoices', 'totalApplications', 'officeStats', 'failedPayments', 'auditLogs'
        ))->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request, AuditTrail $audit)
    {
        $this->authorizeAdmin($request);
        $kind = $request->validate(['kind' => ['required', 'in:office,member,fee,schedule,block_day']])['kind'];
        $officeId = DB::transaction(function () use ($request, $audit, $kind) {
            $office = $request->filled('office_id') ? PassportOffice::whereKey($request->integer('office_id'))->lockForUpdate()->firstOrFail() : null;
            $subject = match ($kind) {
                'office' => $this->saveOffice($request, $office),
                'member' => $this->saveMember($request, $office),
                'fee' => PassportFeeSetting::create($request->validate([
                    'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
                    'currency' => ['required', 'string', 'max:20'], 'effective_from' => ['required', 'date'],
                ]) + ['is_active' => true, 'created_by' => $request->user()->id]),
                'schedule' => $this->saveSchedule($request, $office),
                'block_day' => $this->toggleDayBlock($request, $office),
            };
            $audit->record('passport.settings.'.$kind, $subject->getTable(), $subject->id, $request->user(),
                changes: ['changed_fields' => array_keys($subject->getChanges())]);

            return $kind === 'office' ? $subject->id : $office?->id;
        });

        return redirect()->route('admin.passport.manage', ['office' => $officeId])->with('status', 'حُفظت إعدادات الجوازات.');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless(MockCivilSystems::enabled() && $request->user()->is_active && $request->user()->role === 'admin', 403);
    }

    private function saveOffice(Request $request, ?PassportOffice $office): PassportOffice
    {
        $code = Rule::unique('passport_offices', 'code');
        if ($office) {
            $code->ignore($office);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'code' => ['required', 'alpha_dash:ascii', 'max:30', $code],
            'governorate_id' => ['required', 'exists:residence_governorates,id'], 'address' => ['nullable', 'string', 'max:200'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);
        if ($office && $office->applications()->exists() && (int) $data['governorate_id'] !== $office->governorate_id) {
            throw ValidationException::withMessages(['governorate_id' => 'لدى المكتب طلبات مسجلة في محافظته الحالية.']);
        }
        $office ??= new PassportOffice;
        $office->fill($data + ['is_demo' => true, 'is_active' => $request->boolean('is_active'),
            'accepts_new_issuance' => $request->boolean('accepts_new_issuance')])->save();

        return $office;
    }

    private function saveMember(Request $request, ?PassportOffice $office): PassportOfficeEmployee
    {
        abort_unless($office, 422);
        $data = $request->validate(['user_id' => ['required', Rule::exists('users', 'id')->where('role', 'employee')->where('is_active', true)]]);
        $permissions = collect(array_keys(self::PERMISSIONS))->mapWithKeys(fn ($key) => [$key => $request->boolean($key)])->all();

        return $office->employees()->updateOrCreate($data, $permissions + ['is_active' => $request->boolean('is_active'),
            'granted_by' => $request->user()->id]);
    }

    private function saveSchedule(Request $request, ?PassportOffice $office)
    {
        abort_unless($office, 422);
        $data = $request->validate([
            'schedule_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);
        $schedule = $office->schedules()->whereDate('schedule_date', $data['schedule_date'])
            ->where('start_time', $data['start_time'].':00')->lockForUpdate()->first();
        if ($schedule && ($schedule->booked_count > $data['capacity'] ||
            ($schedule->booked_count > 0 && ($schedule->end_time !== $data['end_time'].':00' || ! $request->boolean('is_active'))))) {
            throw ValidationException::withMessages(['capacity' => 'يتعارض التغيير مع المواعيد المحجوزة.']);
        }
        $schedule ??= $office->schedules()->make(['created_by' => $request->user()->id]);
        $schedule->fill($data + ['is_active' => $request->boolean('is_active'), 'is_day_blocked' => $request->boolean('is_day_blocked')])->save();

        return $schedule;
    }

    private function toggleDayBlock(Request $request, ?PassportOffice $office): PassportOffice
    {
        abort_unless($office, 422);
        $data = $request->validate([
            'schedule_date' => ['required', 'date', 'after_or_equal:today'],
            'is_day_blocked' => ['required', 'boolean'],
        ]);
        $office->schedules()
            ->whereDate('schedule_date', $data['schedule_date'])
            ->update(['is_day_blocked' => (bool) $data['is_day_blocked']]);

        return $office;
    }
}
