<?php

namespace App\Http\Middleware;

use App\Models\GovernmentService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCitizenDataIsComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $missing = $user->missingCitizenFields();
        if ($missing !== []) {
            $serviceParam = $request->route('service') ?? $request->query('service');
            $serviceCode = match (true) {
                $serviceParam instanceof GovernmentService => $serviceParam->code,
                is_numeric($serviceParam) => GovernmentService::whereKey((int) $serviceParam)->value('code'),
                is_string($serviceParam) && $serviceParam !== '' => $serviceParam,
                default => null,
            };

            // Modern citizens registered without a national ID yet are allowed to start first-time ID
            // or birth-certificate flows subject to User::allowsCitizenService(), rather than being bounced to /profile.
            if ($user->registration_status !== null
                && $missing === ['الرقم الوطني']
                && in_array($serviceCode, ['birth-certificate-first-issue', 'identity-first-issue'], true)) {
                return $next($request);
            }

            return redirect()->route('profile.edit')->with('citizen_data_error', 'بياناتك غير مكتملة. استكمل بيانات الاتصال من الملف الشخصي، وراجع الجهة المختصة لتصحيح البيانات الرسمية قبل بدء الخدمة.');
        }

        return $next($request);
    }
}
