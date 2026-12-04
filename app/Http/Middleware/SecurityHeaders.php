<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;

        if (! $headers->has('X-Frame-Options')) {
            $headers->set('X-Frame-Options', 'DENY');
        }

        if (! $headers->has('X-Content-Type-Options')) {
            $headers->set('X-Content-Type-Options', 'nosniff');
        }

        if (! $headers->has('Referrer-Policy')) {
            $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }

        if (! $headers->has('Permissions-Policy')) {
            $headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(), payment=(), usb=()');
        }

        if (! $headers->has('Cross-Origin-Opener-Policy')) {
            $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        }

        if (! $headers->has('Cross-Origin-Resource-Policy')) {
            $headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        }

        if (! $headers->has('X-Permitted-Cross-Domain-Policies')) {
            $headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        }

        if (! $headers->has('X-XSS-Protection')) {
            $headers->set('X-XSS-Protection', '0');
        }

        if ($request->isSecure() && ! $headers->has('Strict-Transport-Security')) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $contentType = strtolower((string) $headers->get('Content-Type', ''));
        if (! $headers->has('Content-Security-Policy') && ($contentType === '' || str_contains($contentType, 'text/html'))) {
            $headers->set(
                'Content-Security-Policy',
                "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'"
            );
        }

        if ((Auth::guard('web')->check() || Auth::guard('postal')->check())
            && in_array($headers->get('Cache-Control'), [null, '', 'no-cache, private'], true)) {
            $headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
