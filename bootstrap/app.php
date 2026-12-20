<?php

use App\Http\Middleware\AuditDemoCivilRegistryDenials;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [EnsureAccountIsActive::class]);
        $middleware->alias(['role' => EnsureUserHasRole::class, 'demo.registry.audit' => AuditDemoCivilRegistryDenials::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if ($exception->getStatusCode() === 419 && $request->isMethod('POST') && $request->routeIs('logout') && ! $request->expectsJson()) {
                return redirect()->route($request->user() ? 'logout.confirm' : 'home', status: 303)
                    ->header('Cache-Control', 'no-store, private');
            }

            if ($exception->getStatusCode() === 419 && $request->isMethod('POST') && $request->is('login') && ! $request->expectsJson()) {
                return redirect()->route('login')->withErrors([
                    'identifier' => 'انتهت جلسة تسجيل الدخول. أعد إدخال بياناتك في النموذج الجديد ثم حاول مرة أخرى.',
                ])->header('Cache-Control', 'no-store, private');
            }

            return null;
        });
        $exceptions->dontFlash(['code', 'otp', 'captcha', 'evidence_reference', 'biometric_data', 'image', 'template']);
    })->create();
