<?php

namespace App\Http\Controllers;

use App\Models\Institution;
use App\Models\LicenseExam;
use App\Models\User;
use App\Models\VerificationCode;
use App\Services\Licensing\CivilLookup;
use App\Services\Licensing\CodeService;
use App\Services\Licensing\ExamService;
use App\Services\Licensing\Partners;
use App\Services\Oversight\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Simulated partner systems: hospitals, theory test centres, practical driving test centres. */
class PartnerPortalController extends Controller
{
    public function hub()
    {
        return view('partners.hub', ['institutions' => Institution::where('is_active', true)->orderBy('type')->orderBy('id')->get()]);
    }

    public function dashboard(Request $request)
    {
        $user = $request->user();
        $type = Partners::examTypeFor($user);
        abort_unless($type && Partners::institutionOk($user), 403);
        $model = Partners::modelFor($type);
        $base = $model::where('institution_id', $user->institution_id);
        $stats = [
            'pending' => (clone $base)->where('status', 'pending_approval')->count(),
            'approved' => (clone $base)->where('status', 'approved')->count(),
            'codes' => VerificationCode::where('institution_id', $user->institution_id)->where('exam_type', $type)->count(),
        ];
        $recent = (clone $base)->latest('id')->limit(8)->get();

        return view('partners.dashboard', [
            'type' => $type, 'stats' => $stats, 'recent' => $recent, 'institution' => Institution::find($user->institution_id),
            'canRecord' => Partners::canRecord($user), 'roleLabel' => Partners::ROLE_LABELS[$user->role],
        ]);
    }

    public function index(Request $request, string $type)
    {
        Gate::authorize('viewAny', Partners::modelFor($type));
        $user = $request->user();
        $exams = Partners::modelFor($type)::where('institution_id', $user->institution_id)
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))->latest('id')->paginate(15)->withQueryString();

        return view('partners.exams.index', compact('type', 'exams'));
    }

    public function create(string $type)
    {
        Gate::authorize('record', Partners::modelFor($type));

        return view('partners.exams.create', ['type' => $type, 'person' => null, 'staffView' => null, 'options' => ExamService::MEDICAL_OPTIONS]);
    }

    public function lookup(Request $request, string $type, CivilLookup $civil, AuditTrail $audit)
    {
        Gate::authorize('record', Partners::modelFor($type));
        $request->validate(['national_id' => ['required', 'string', 'max:30']], ['national_id.required' => 'أدخل الرقم الوطني للمواطن.']);
        $person = $civil->personOrFail($request->input('national_id'));
        $audit->record('partner.citizen_lookup', 'civil_person', $person->id, $request->user(), 'success', ['action' => 'lookup']);

        return view('partners.exams.create', ['type' => $type, 'person' => $person, 'staffView' => $civil->staffView($person), 'options' => ExamService::MEDICAL_OPTIONS]);
    }

    public function store(Request $request, string $type, ExamService $exams)
    {
        Gate::authorize('record', Partners::modelFor($type));
        $exam = $exams->record($request->user(), $type, $request->all());

        return redirect()->route('partners.exams.show', [$type, $exam->id])->with('status', 'سُجّلت النتيجة وهي بانتظار الاعتماد.');
    }

    public function show(Request $request, string $type, int $id)
    {
        $exam = Partners::modelFor($type)::findOrFail($id);
        Gate::authorize('view', $exam);
        $code = $exam->code();

        return view('partners.exams.show', ['type' => $type, 'exam' => $exam, 'code' => $code, 'person' => $exam->person(), 'revealed' => session('revealed_code')]);
    }

    public function approve(Request $request, string $type, int $id, ExamService $exams)
    {
        $exam = Partners::modelFor($type)::findOrFail($id);
        Gate::authorize('approve', $exam);
        $code = $exams->approve($request->user(), $exam);
        if ($code) {
            return redirect()->route('partners.exams.show', [$type, $id])->with('status', 'اعتُمدت النتيجة وصدر كود الاجتياز وأُرسل إشعار للمواطن.')->with('revealed_code', $code->plain());
        }

        return redirect()->route('partners.exams.show', [$type, $id])->with('status', 'اعتُمدت النتيجة. لم يصدر كود اجتياز لأن النتيجة غير ناجحة.');
    }

    public function revoke(Request $request, int $id, CodeService $codes)
    {
        $code = VerificationCode::findOrFail($id);
        $exam = $code->exam();
        abort_unless($exam, 404);
        Gate::authorize('manage', $exam);
        $codes->revoke($code, $request->user());

        return back()->with('status', 'أُلغي الكود.');
    }

    public function adminOverview()
    {
        return view('partners.admin', [
            'institutions' => Institution::withCount('staff')->orderBy('type')->get(),
            'staff' => User::whereIn('role', Partners::ALL_ROLES)->orderBy('role')->get(['id', 'name', 'email', 'username', 'role', 'institution_id', 'is_active']),
            'codeStats' => VerificationCode::select('exam_type', 'status', DB::raw('count(*) as total'))->groupBy('exam_type', 'status')->get(),
            'sms' => DB::table('simulated_sms_messages')->latest('id')->limit(10)->get(),
        ]);
    }
}
