<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Oversight\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class EmployeePasswordController extends Controller
{
    public function form(Request $request, string $token)
    {
        return response()->view('auth.employee-reset', ['token' => $token, 'email' => $request->query('email')])->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'max:255', 'confirmed', PasswordRule::min(8)->letters()->numbers()->symbols()],
        ]);
        $status = Password::reset($data + ['password_confirmation' => $request->input('password_confirmation')], function (User $user, string $password) use ($request) {
            abort_unless(in_array($user->role, ['citizen', 'employee', 'admin'], true) && $user->is_active, 422);
            if (in_array($user->role, ['employee', 'admin'], true)) {
                Validator::make(
                    ['password' => $request->input('password')],
                    ['password' => ['required', 'string', 'max:255', PasswordRule::min(12)->mixedCase()->letters()->numbers()->symbols()]]
                )->validate();
            }
            DB::transaction(function () use ($user, $password) {
                $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                abort_unless($locked->is_active, 422);
                $locked->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                    'auth_version' => (int) $locked->auth_version + 1,
                ])->save();
                $event = $locked->role === 'citizen' ? 'citizen.password_reset' : 'employee.password_reset';
                app(AuditTrail::class)->record($event, 'user', $locked->id, $locked);
            });
        });

        if ($status === Password::PASSWORD_RESET) {
            $request->session()->regenerate(true);

            return redirect()->route('login')->with('status', 'تم تغيير كلمة المرور.');
        }

        return back()->withErrors(['email' => 'الرابط غير صالح أو منتهي الصلاحية.']);
    }
}
