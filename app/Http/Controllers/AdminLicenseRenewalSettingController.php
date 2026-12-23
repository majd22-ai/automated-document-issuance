<?php

namespace App\Http\Controllers;

use App\Models\LicenseRenewalSetting;
use App\Services\Oversight\AuditTrail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class AdminLicenseRenewalSettingController extends Controller
{
    public function index(): Response
    {
        $settings = LicenseRenewalSetting::with('updater:id,name')->orderBy('years')->get();

        return response()
            ->view('admin.license-renewal-settings.index', compact('settings'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'years' => ['required', 'integer', 'min:1', 'max:20', 'unique:license_renewal_settings,years'],
            'label' => ['required', 'string', 'max:80'],
            'fee' => ['required', 'numeric', 'min:1', 'max:500000'],
            'currency' => ['required', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
            'requires_theory_test' => ['sometimes', 'boolean'],
            'requires_practical_test' => ['sometimes', 'boolean'],
        ]);

        $setting = DB::transaction(function () use ($request, $validated) {
            $item = LicenseRenewalSetting::create([
                'years' => (int) $validated['years'],
                'label' => trim($validated['label']),
                'fee' => number_format((float) $validated['fee'], 2, '.', ''),
                'currency' => trim($validated['currency']),
                'is_active' => $request->boolean('is_active', true),
                'requires_theory_test' => $request->boolean('requires_theory_test', false),
                'requires_practical_test' => $request->boolean('requires_practical_test', false),
                'updated_by' => $request->user()->id,
            ]);

            app(AuditTrail::class)->record(
                'license_renewal_setting.created',
                LicenseRenewalSetting::class,
                $item->id,
                $request->user(),
                changes: ['years' => $item->years, 'fee' => $item->fee, 'is_active' => $item->is_active]
            );

            return $item;
        });

        return back()->with('status', "تمت إضافة خيار مدة التجديد ({$setting->label}) بنجاح.");
    }

    public function update(Request $request, LicenseRenewalSetting $setting): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'fee' => ['required', 'numeric', 'min:1', 'max:500000'],
            'currency' => ['required', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
            'requires_theory_test' => ['sometimes', 'boolean'],
            'requires_practical_test' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $setting, $validated) {
            $locked = LicenseRenewalSetting::whereKey($setting->id)->lockForUpdate()->firstOrFail();
            $locked->forceFill([
                'label' => trim($validated['label']),
                'fee' => number_format((float) $validated['fee'], 2, '.', ''),
                'currency' => trim($validated['currency']),
                'is_active' => $request->boolean('is_active'),
                'requires_theory_test' => $request->boolean('requires_theory_test'),
                'requires_practical_test' => $request->boolean('requires_practical_test'),
                'updated_by' => $request->user()->id,
            ])->save();

            app(AuditTrail::class)->record(
                'license_renewal_setting.updated',
                LicenseRenewalSetting::class,
                $locked->id,
                $request->user(),
                changes: ['years' => $locked->years, 'fee' => $locked->fee, 'is_active' => $locked->is_active]
            );
        });

        return back()->with('status', "تم تحديث إعدادات مدة التجديد ({$setting->years} سنوات) بنجاح.");
    }
}
