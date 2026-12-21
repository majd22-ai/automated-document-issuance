<?php

namespace Tests\Feature;

use App\Models\GovernmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EServicesAndInquiriesE2ETest extends TestCase
{
    use RefreshDatabase;

    public function test_hub_only_offers_the_remaining_sectors(): void
    {
        GovernmentService::query()->update(['is_active' => true]);

        $page = $this->get(route('e-services.index'))->assertOk()
            ->assertSee(route('services.catalog.show', 'birth-certificate-first-issue'))
            ->assertSee(route('services.catalog.show', 'identity-first-issue'))
            ->assertSee(route('services.catalog.show', 'identity-renewal'))
            ->assertSee('بدل فاقد أو تالف البطاقة الشخصية')
            ->assertSee(route('services.catalog.show', 'license-first-issue'))
            ->assertSee(route('services.catalog.show', 'license-renewal'))
            ->assertSee(route('services.catalog.show', 'passport-first-issue'))
            ->assertSee(route('services.catalog.show', 'passport-renewal'))
            ->assertDontSee('إصدار بدل تالف للبطاقة الشخصية')
            ->assertDontSee('إصدار شهادة وفاة')
            ->assertDontSee('إصدار قيد عائلي')
            ->assertDontSee('تصحيح قيد أو بيانات السجل المدني')
            ->assertDontSee('بدل فاقد أو تالف جواز سفر')
            ->assertDontSee('بدل فاقد أو تالف رخصة قيادة')
            ->assertDontSee('إصدار وتجديد استمارة مركبة')
            ->assertDontSee('نقل ملكية مركبة')
            ->assertDontSee('الاستعلام وسداد المخالفات المرورية');

        $this->get(route('services.identity'))->assertOk()
            ->assertSee('بدل فاقد أو تالف البطاقة الشخصية')
            ->assertDontSee('إصدار بدل تالف للبطاقة الشخصية')
            ->assertDontSee('إصدار شهادة وفاة')
            ->assertDontSee('إصدار قيد عائلي')
            ->assertDontSee('تصحيح قيد أو بيانات السجل المدني');

        foreach ([
            'death-certificate-first-issue',
            'identity-damaged',
            'family-record-issuance',
            'civil-record-correction',
            'passport-lost-replacement',
            'license-lost-replacement',
            'vehicle-registration-renewal',
            'vehicle-ownership-transfer',
            'traffic-violations-inquiry',
        ] as $removedCode) {
            $this->get('/services/'.$removedCode)->assertNotFound();
        }

        foreach (['residency', 'public_security', 'appointments', 'documents', 'dependents_payments'] as $sector) {
            $page->assertDontSee('id="sector-'.$sector.'"', false);
        }
        foreach (['عرض بيانات الهوية وتحديث التواصل', 'عرض الجواز في الوثائق الرقمية', 'إدارة المركبات والمخالفات المرورية'] as $label) {
            $page->assertDontSee($label);
        }

        $this->get(route('home'))->assertOk()->assertDontSee('خدمات الأمن العام');
        $this->get('/services/public-security')->assertNotFound();
        $this->get('/inquiries/residency')->assertNotFound();
        $this->get('/inquiries/public_security')->assertNotFound();
        $this->get(route('inquiries.sector', 'traffic'))->assertOk();

        $retired = GovernmentService::whereIn('document_type', GovernmentService::RETIRED_PUBLIC_DOCUMENT_TYPES)->get();
        foreach ($retired as $service) {
            $this->get($service->publicUrl())->assertNotFound();
        }

        foreach (['criminal-clearance', 'firearm-license', 'airgun-loss-report', 'security-statement'] as $document) {
            $this->get('/verify/'.$document.'/'.str_repeat('a', 64))->assertNotFound();
        }
    }
}
