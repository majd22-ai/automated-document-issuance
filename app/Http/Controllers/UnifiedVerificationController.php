<?php

namespace App\Http\Controllers;

use App\Services\Pdf\VerificationService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UnifiedVerificationController extends Controller
{
    public function __construct(private VerificationService $verification) {}

    public function index(Request $request): Response
    {
        $query = trim((string) $request->query('code', ''));
        $result = $query !== '' ? $this->verification->verify($query)->toArray() : null;

        return $this->render($query, $result);
    }

    public function verify(Request $request): Response
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:120'],
        ]);

        $query = trim($validated['code']);
        $result = $this->verification->verify($query)->toArray();

        return $this->render($query, $result);
    }

    public function showToken(string $token): Response
    {
        $result = $this->verification->verify($token)->toArray();

        return $this->render('', $result);
    }

    private function render(string $query, ?array $result): Response
    {
        return response()
            ->view('public.verify', compact('query', 'result'))
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('X-Content-Type-Options', 'nosniff');
    }
}
