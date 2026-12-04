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
                    ['label' => 'عرض بيانات الهوية وتحديث التواصل', 'route' => route('profile.edit')],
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
                    ['label' => 'عرض الجواز في الوثائق الرقمية', 'route' => route('citizen.digital-documents')],
                    ['label' => 'الاستعلام عن طلبات الجوازات', 'route' => route('inquiries.sector', 'passports')],
                ],
            ],
            [
                'key' => 'residency',
                'title' => 'خدمات الإقامة وشؤون المقيمين',
                'icon' => 'briefcase',
                'description' => 'إصدار وتجديد الإقامة التجريبية، الاستعلام عن الصلاحية، وإدارة التابعين.',
                'codes' => ['residency-first-issue', 'residency-renewal'],
                'tools' => [
                    ['label' => 'الاستعلام عن صلاحية وطلبات الإقامة', 'route' => route('inquiries.sector', 'residency')],
                    ['label' => 'إدارة التابعين وأفراد الأسرة', 'route' => route('citizen.family')],
                ],
            ],
            [
                'key' => 'traffic',
                'title' => 'خدمات المرور والمركبات',
                'icon' => 'car',
                'description' => 'المركبات، رخص السير، المخالفات المرورية وسدادها، ورخص القيادة إصدارًا وتجديدًا واستبدالًا.',
                'codes' => ['license-first-issue', 'license-renewal', 'license-lost-replacement', 'vehicle-registration-renewal', 'vehicle-ownership-transfer', 'traffic-violations-inquiry'],
                'tools' => [
                    ['label' => 'إدارة المركبات والمخالفات المرورية', 'route' => route('citizen.vehicles')],
                    ['label' => 'الاستعلام عن المركبات والمخالفات', 'route' => route('inquiries.sector', 'traffic')],
                ],
            ],
            [
                'key' => 'public_security',
                'title' => 'خدمات الأمن العام',
                'icon' => 'shield',
                'description' => 'شهادة خلو السوابق، رخص السلاح، بلاغات فقدان/تلف السلاح الهوائي، وطلبات الإفادة الأمنية.',
                'codes' => ['criminal-clearance-first-issue', 'firearm-license-first-issue', 'airgun-license-loss-damage', 'security-statement-request'],
                'tools' => [
                    ['label' => 'استعلامات الأمن العام', 'route' => route('inquiries.sector', 'public_security')],
                ],
            ],
            [
                'key' => 'appointments',
                'title' => 'خدمات المواعيد',
                'icon' => 'calendar',
                'description' => 'حجز موعد جديد، اختيار القطاع والفرع والوقت المتاح، وتعديل أو إلغاء المواعيد.',
                'codes' => [],
                'tools' => [
                    ['label' => 'مواعيدي وحجوزاتي', 'route' => auth()->check() && auth()->user()->role === 'citizen' ? route('citizen.appointments.index') : route('appointments.book')],
                    ['label' => 'الاستعلام عن المواعيد', 'route' => route('inquiries.sector', 'appointments')],
                ],
            ],
            [
                'key' => 'documents',
                'title' => 'خدمات الوثائق الرقمية والتحقق',
                'icon' => 'file',
                'description' => 'عرض الهوية الرقمية والجواز والإقامة ورخص القيادة والسير مع رمز QR تجريبي والتحقق الموحد.',
                'codes' => [],
                'tools' => [
                    ['label' => 'محفظة الوثائق الرقمية QR', 'route' => auth()->check() && auth()->user()->role === 'citizen' ? route('citizen.digital-documents') : route('login')],
                    ['label' => 'بوابة التحقق الإلكتروني من الوثائق', 'route' => route('public.verify')],
                    ['label' => 'استعلامات الوثائق الرقمية', 'route' => route('inquiries.sector', 'documents')],
                ],
            ],
            [
                'key' => 'dependents_payments',
                'title' => 'التابعين والمدفوعات الحكومية التجريبية',
                'icon' => 'clipboard-list',
                'description' => 'إدارة التابعين ووثائقهم، عرض الفواتير المستحقة، الدفع التجريبي، والإيصالات.',
                'codes' => [],
                'tools' => [
                    ['label' => 'التابعين وأفراد الأسرة', 'route' => auth()->check() && auth()->user()->role === 'citizen' ? route('citizen.family') : route('login')],
                    ['label' => 'الرسوم والفواتير والمدفوعات', 'route' => auth()->check() && auth()->user()->role === 'citizen' ? route('citizen.payments.index') : route('login')],
                    ['label' => 'استعلامات المدفوعات', 'route' => route('inquiries.sector', 'payments')],
                ],
            ],
        ];

        return response()->view('public.e-services', compact('sectors', 'services'))
            ->header('Cache-Control', 'no-store, private');
    }
}
