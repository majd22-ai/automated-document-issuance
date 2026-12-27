<?php

namespace App\Http\Controllers;

use App\Models\LicenseApplication;
use App\Models\User;
use App\Services\Licensing\CivilLookup;
use App\Services\Licensing\CodeService;
use App\Services\Licensing\LicenseApplicationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CitizenLicenseController extends Controller
{
    public function index(Request $request)
    {
        $apps = LicenseApplication::where('user_id', $request->user()->id)->latest('id')->get();

        return view('citizen.license.index', ['apps' => $apps, 'nationalId' => $request->user()->nationalIdentity()]);
    }

    public function start(Request $request, LicenseApplicationService $svc)
    {
        $request->validate(['national_id' => ['required', 'string', 'max:30']], ['national_id.required' => 'أدخل رقمك الوطني.']);
        $app = $svc->start($request->user(), app(CivilLookup::class)->normalize((string) $request->input('national_id')) ?: 'x');

        return redirect()->route('citizen.license.show', $app)->with('status', 'تم استرجاع بياناتك من السجل المدني.');
    }

    public function show(Request $request, LicenseApplication $application, LicenseApplicationService $svc, CodeService $codes)
    {
        Gate::authorize('view', $application);
        $progress = $svc->progress($application);
        $myCodes = \App\Models\VerificationCode::where('national_id', $application->national_id)->where('status', '!=', 'revoked')
            ->where('expires_at', '>=', now())->where(fn ($q) => $q->whereNull('license_application_id')->orWhere('license_application_id', $application->id))
            ->latest('id')->get();

        return view('citizen.license.show', [
            'app' => $application, 'progress' => $progress, 'myCodes' => $myCodes, 'extraFields' => LicenseApplicationService::EXTRA_FIELDS,
            'classes' => config('licensing.license_classes'), 'license' => $application->license,
        ]);
    }

    public function extra(Request $request, LicenseApplication $application, LicenseApplicationService $svc)
    {
        Gate::authorize('edit', $application);
        $svc->saveExtra($request->user(), $application, $request->all());

        return back()->with('status', 'حُفظت البيانات.');
    }

    public function redeem(Request $request, LicenseApplication $application, CodeService $codes)
    {
        Gate::authorize('edit', $application);
        $request->validate(['code' => ['required', 'string', 'max:30']], ['code.required' => 'أدخل كود اجتياز الاختبار.']);
        $code = $codes->redeem($request->user(), $application, (string) $request->input('code'));

        return back()->with('status', 'تم التحقق من كود '.$code->label().' واسترجاع نتيجته.');
    }

    public function submit(Request $request, LicenseApplication $application, LicenseApplicationService $svc)
    {
        Gate::authorize('edit', $application);
        $svc->submit($request->user(), $application, $request->boolean('declaration'));

        return redirect()->route('citizen.license.show', $application)->with('status', 'أُرسل طلبك برقم المعاملة '.$application->reference.'.');
    }
}
