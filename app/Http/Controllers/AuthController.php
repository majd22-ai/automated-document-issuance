<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DemoNeighborhoods;
use Illuminate\Auth\Events\Failed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['sometimes', 'boolean'],
            'redirect' => ['nullable', 'string', 'max:2048'],
        ], [
            'identifier.required' => 'أدخل الرقم الوطني أو اسم المستخدم أو البريد الإلكتروني أو رقم الجوال.',
            'password.required' => 'كلمة المرور مطلوبة.',
        ]);
        $identifier = trim($validated['identifier']);
        $eligible = User::query()->when(! app()->environment(['local', 'testing']),
            fn ($query) => $query->where('email', 'not like', '%'.DemoNeighborhoods::EMAIL_SUFFIX));
        $accounts = (clone $eligible)->where(fn ($query) => filter_var($identifier, FILTER_VALIDATE_EMAIL)
            ? $query->where('email', $identifier)
            : $query->where('username', $identifier)->orWhere('national_id', $identifier)->orWhere('digital_account_id', $identifier))
            ->limit(2)->get(['id', 'role', 'national_id', 'username', 'registration_status']);
        if ($accounts->isEmpty() && ($phones = $this->phoneIdentifiers($identifier))) {
            $accounts = $eligible->where('role', 'citizen')->whereIn('phone', $phones)->limit(2)->get(['id', 'role', 'national_id', 'username', 'registration_status']);
        }
        if ($accounts->count() !== 1) {
            event(new Failed(config('auth.defaults.guard'), null, []));
        }
        $account = $accounts->count() === 1 ? $accounts->first() : null;
        if ($account && $account->role === 'citizen') {
            if (filled($account->national_id) && $identifier !== (string) $account->national_id) {
                event(new Failed(config('auth.defaults.guard'), $account, []));

                return back()->withErrors(['identifier' => 'المواطن الذي يمتلك بطاقة شخصية يجب عليه تسجيل الدخول باستخدام الرقم الوطني وكلمة المرور فقط.'])
                    ->withInput($request->only('identifier', 'remember'));
            }
            if (blank($account->national_id) && $account->registration_status !== null && $identifier !== (string) $account->username) {
                event(new Failed(config('auth.defaults.guard'), $account, []));

                return back()->withErrors(['identifier' => 'المواطن الذي لا يمتلك بطاقة شخصية يجب عليه تسجيل الدخول باستخدام اسم المستخدم وكلمة المرور.'])
                    ->withInput($request->only('identifier', 'remember'));
            }
        }
        if (! $account || ! Auth::attempt([
            'id' => $account->id, 'password' => $validated['password'], 'is_active' => true,
        ], $request->boolean('remember'))) {
            return back()->withErrors(['identifier' => 'بيانات الدخول غير صحيحة أو الحساب غير متاح.'])
                ->withInput($request->only('identifier', 'remember'));
        }

        $request->session()->regenerate();
        if ($request->user()->needsCitizenActivation()) {
            $request->session()->forget('url.intended');

            return redirect()->route('citizen.account.status')->with('status', 'تم إنشاء حسابك بنجاح. يرجى استكمال إجراءات تفعيل الحساب للتحقق من هويتك والاستفادة من الخدمات الإلكترونية.');
        }
        $role = $request->user()->role;
        if (! in_array($role, [...User::ROLES, ...User::PARTNER_ROLES], true)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['identifier' => 'هذا الحساب لا يملك دورًا صالحًا. راجع الإدارة.']);
        }
        $intended = $request->session()->pull('url.intended');
        $target = $validated['redirect'] ?? $intended;
        $origin = $request->getSchemeAndHttpHost();
        if (is_string($target) && str_starts_with($target, $origin.'/')) {
            $target = substr($target, strlen($origin));
        }

        if (is_string($target) && $this->safeDestination($target, $role)) {
            return redirect($target);
        }

        return redirect()->route($role.'.dashboard');
    }

    private function phoneIdentifiers(string $identifier): array
    {
        $phone = preg_replace('/[\s()-]/u', '', $identifier);
        if (preg_match('/^(?:\+967|00967|967)?([0-9]{9})$/D', $phone, $parts)) {
            $local = $parts[1];

            return [$local, '+967'.$local, '00967'.$local, '967'.$local];
        }

        return preg_match('/^\+[1-9][0-9]{7,14}$/D', $phone) ? [$phone] : [];
    }

    private function safeDestination(string $target, string $role): bool
    {
        $decoded = rawurldecode($target);
        if (! str_starts_with($decoded, '/') || str_starts_with($decoded, '//') || preg_match('/[\\\\\x00-\x20]/', $decoded) || str_contains($decoded, '..')) {
            return false;
        }
        $path = parse_url($decoded, PHP_URL_PATH);

        return $path === '/profile' || (is_string($path) && str_starts_with($path, '/'.$role.'/'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
