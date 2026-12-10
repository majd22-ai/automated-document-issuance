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
                'title' => 'الهوية الوطنية والأحوال المدنية',
                'icon' => 'identity',
                'description' => 'إصدار وتجديد البطاقة الشخصية، بدل فاقد وتالف، شهادات الميلاد والوفاة، القيد العائلي، وتحديث البيانات.',
                'codes' => ['identity-first-issue', 'identity-renewal', 'identity-lost', 'identity-damaged', 'birth-certificate-first-issue', 'death-certificate-first-issue', 'family-record-issuance', 'civil-record-correction'],
                'tools' => [
                    ['label' => 'الاستعلام عن طلبات الهوية والأحوال', 'route' => route('inquiries.sector', 'identity')],
                ],
            ],
            [
                'key' => 'passports',
                'title' => 'خدمات الجوازات',
                'icon' => 'passport',
                'description' => 'إصدار جواز سفر تجريبي، تجديد الجواز، بدل فاقد أو تالف، وعرض بيانات وسجل الجوازات.',
                'codes' => ['passport-first-issue', 'passport-renewal', 'passport-lost-replacement'],
                'tools' => [
                    ['label' => 'الاستعلام عن طلبات الجوازات', 'route' => route('inquiries.sector', 'passports')],
                ],
            ],
            [
                'key' => 'traffic',
                'title' => 'خدمات المرور والمركبات',
                'icon' => 'car',
                'description' => 'المركبات، رخص السير، المخالفات المرورية وسدادها، ورخص القيادة إصدارًا وتجديدًا واستبدالًا.',
                'codes' => ['license-first-issue', 'license-renewal', 'license-lost-replacement', 'vehicle-registration-renewal', 'vehicle-ownership-transfer', 'traffic-violations-inquiry'],
                'tools' => [
                    ['label' => 'الاستعلام عن المركبات والمخالفات', 'route' => route('inquiries.sector', 'traffic')],
                ],
            ],
        ];

        return response()->view('public.e-services', compact('sectors', 'services'))
            ->header('Cache-Control', 'no-store, private');
    }
}
