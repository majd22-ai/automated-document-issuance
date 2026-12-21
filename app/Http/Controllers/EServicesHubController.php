<?php

namespace App\Http\Controllers;

use App\Models\GovernmentService;
use Illuminate\Http\Response;

class EServicesHubController extends Controller
{
    public function index(): Response
    {
        $services = GovernmentService::where('is_active', true)->orderBy('id')->get()->keyBy('code');

        $sectors = [
            [
                'key' => 'identity',
                'title' => 'الأحوال المدنية',
                'icon' => 'identity',
                'description' => 'إصدار شهادة ميلاد، إصدار البطاقة الشخصية لأول مرة، تجديد البطاقة، وبدل فاقد أو تالف.',
                'codes' => ['birth-certificate-first-issue', 'identity-first-issue', 'identity-renewal', 'identity-lost'],
                'tools' => [
                    ['label' => 'الاستعلام عن طلبات الأحوال المدنية', 'route' => route('inquiries.sector', 'identity')],
                ],
            ],
            [
                'key' => 'traffic',
                'title' => 'الإدارة العامة للمرور',
                'icon' => 'car',
                'description' => 'إصدار رخصة قيادة لأول مرة وتجديد رخصة القيادة.',
                'codes' => ['license-first-issue', 'license-renewal'],
                'tools' => [
                    ['label' => 'الاستعلام عن طلبات المرور', 'route' => route('inquiries.sector', 'traffic')],
                ],
            ],
            [
                'key' => 'passports',
                'title' => 'مصلحة الجوازات',
                'icon' => 'passport',
                'description' => 'إصدار جواز سفر لأول مرة وتجديد جواز السفر.',
                'codes' => ['passport-first-issue', 'passport-renewal'],
                'tools' => [
                    ['label' => 'الاستعلام عن طلبات الجوازات', 'route' => route('inquiries.sector', 'passports')],
                ],
            ],
        ];

        return response()->view('public.e-services', compact('sectors', 'services'))
            ->header('Cache-Control', 'no-store, private');
    }
}
