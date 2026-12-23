<?php

namespace Tests\Feature;

use App\Models\CitizenServiceRequest;
use App\Models\SimulatedDocumentBundle;
use App\Models\SimulatedPoliceReport;
use App\Models\SimulatedPublicationRequest;
use App\Models\User;
use App\Services\PhotoQuality;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class LostCardSimulationSystemTest extends TestCase
{
    use RefreshDatabase;

    private function makeCitizen(string $name = 'أحمد محمد علي السالمي'): User
    {
        return User::factory()->create([
            'role' => 'citizen',
            'name' => $name,
            'phone' => '77'.random_int(1000000, 9999999),
            'national_id' => '010'.random_int(10000000, 99999999),
            'is_active' => true,
        ]);
    }

    public function test_1_to_5_police_report_creation_validation_unique_number_pdf_and_idempotency(): void
    {
        Storage::fake('local');
        $citizen = $this->makeCitizen();

        // 2. Reject missing mandatory fields
        $this->actingAs($citizen)
            ->post(route('simulation.lost-card.police.store'), [
                'citizen_name' => 'أحمد',
            ])
            ->assertSessionHasErrors(['citizen_name', 'residence', 'loss_date', 'loss_location']);

        // 1 & 3 & 19. Valid report + unique number + idempotency prevents duplicate on double submit
        $key = (string) Str::uuid();
        $payload = [
            'citizen_name' => $citizen->name,
            'national_number' => '01011153788',
            'residence' => 'أمانة العاصمة - السبعين',
            'loss_date' => now()->subDays(2)->format('Y-m-d'),
            'loss_location' => 'شارع الزبيري',
            'loss_circumstances' => 'street',
            'idempotency_key' => $key,
        ];

        $resp1 = $this->actingAs($citizen)->post(route('simulation.lost-card.police.store'), $payload);
        $report = SimulatedPoliceReport::firstOrFail();
        $resp1->assertRedirect(route('simulation.lost-card.police.show', $report));
        $this->assertMatchesRegularExpression('/^SIM-POL-\d{4}-\d{6}$/', $report->report_number);

        // Repeat with same idempotency_key -> does NOT duplicate
        $this->actingAs($citizen)->post(route('simulation.lost-card.police.store'), $payload);
        $this->assertSame(1, SimulatedPoliceReport::count());

        // Second distinct report gets incremented unique number
        $payload['idempotency_key'] = (string) Str::uuid();
        $this->actingAs($citizen)->post(route('simulation.lost-card.police.store'), $payload);
        $this->assertSame(2, SimulatedPoliceReport::count());
        $this->assertNotSame(
            SimulatedPoliceReport::orderBy('id')->first()->report_number,
            SimulatedPoliceReport::orderByDesc('id')->first()->report_number
        );

        // 4 & 5. Valid PDF + copy button present on show screen
        $this->actingAs($citizen)
            ->get(route('simulation.lost-card.police.show', $report))
            ->assertOk()
            ->assertSee($report->report_number)
            ->assertSee('نسخ رقم البلاغ');

        $pdf = $this->actingAs($citizen)->get(route('simulation.lost-card.police.pdf', $report));
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_6_to_14_publication_verification_pdfs_and_two_page_bundle_with_persistence(): void
    {
        Storage::fake('local');
        $citizenA = $this->makeCitizen('سالم علي حسن القحطاني');
        $citizenB = $this->makeCitizen('خالد ناصر يحيى الشرعبي');

        // Create report for citizen A
        $this->actingAs($citizenA)->post(route('simulation.lost-card.police.store'), [
            'citizen_name' => $citizenA->name,
            'national_number' => '01022233344',
            'residence' => 'صنعاء - معين',
            'loss_date' => now()->subDays(3)->format('Y-m-d'),
            'loss_location' => 'جولة عصر',
            'loss_circumstances' => 'transport',
        ]);
        $reportA = SimulatedPoliceReport::firstOrFail();

        // 6. Reject non-existent report number
        $this->actingAs($citizenA)
            ->post(route('simulation.lost-card.publication.verify'), ['police_report_number' => 'SIM-POL-2026-999999'])
            ->assertSessionHasErrors('police_report_number');

        // 7 & 20. Reject another citizen's report & block viewing another citizen's documents
        $this->actingAs($citizenB)
            ->post(route('simulation.lost-card.publication.verify'), ['police_report_number' => $reportA->report_number])
            ->assertSessionHasErrors('police_report_number');
        $this->actingAs($citizenB)->get(route('simulation.lost-card.police.show', $reportA))->assertForbidden();
        $this->actingAs($citizenB)->get(route('simulation.lost-card.police.pdf', $reportA))->assertForbidden();

        // 8 & 9. Create publication linked to report with unique SIM-TH number
        $this->actingAs($citizenA)
            ->post(route('simulation.lost-card.publication.store'), [
                'police_report_number' => $reportA->report_number,
                'card_number' => '01022233344',
                'card_issue_governorate' => 'صنعاء',
                'phone_number' => '771234567',
                'declaration' => '1',
                'idempotency_key' => (string) Str::uuid(),
            ])
            ->assertRedirect();

        $pub = SimulatedPublicationRequest::firstOrFail();
        $this->assertSame($reportA->id, $pub->police_report_id);
        $this->assertMatchesRegularExpression('/^SIM-TH-\d{4}-\d{6}$/', $pub->publication_register_number);

        // 10 & 11. Newspaper PDF + Certificate PDF valid & protected from citizen B
        $newsPdf = $this->actingAs($citizenA)->get(route('simulation.lost-card.publication.newspaper', $pub));
        $newsPdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $newsPdf->getContent());

        $certPdf = $this->actingAs($citizenA)->get(route('simulation.lost-card.publication.certificate', $pub));
        $certPdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $certPdf->getContent());

        $this->actingAs($citizenB)->get(route('simulation.lost-card.publication.show', $pub))->assertForbidden();

        // 12, 13, 14, 18. Unified 2-page PDF bundle matches DB numbers and does not regenerate numbers on reload
        $this->actingAs($citizenA)->post(route('simulation.lost-card.bundle.issue', $pub))->assertRedirect();
        $bundle = SimulatedDocumentBundle::firstOrFail();
        $originalBundleNumber = $bundle->bundle_number;

        // Re-issuing returns the same bundle without creating a new number
        $this->actingAs($citizenA)->post(route('simulation.lost-card.bundle.issue', $pub))->assertRedirect();
        $this->assertSame(1, SimulatedDocumentBundle::count());
        $this->assertSame($originalBundleNumber, SimulatedDocumentBundle::first()->bundle_number);

        $this->actingAs($citizenA)
            ->get(route('simulation.lost-card.bundle.show', $bundle))
            ->assertOk()
            ->assertSee($reportA->report_number)
            ->assertSee($pub->publication_register_number);

        $bundlePdf = $this->actingAs($citizenA)->get(route('simulation.lost-card.bundle.pdf', $bundle));
        $bundlePdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $bytes = $bundlePdf->getContent();
        $this->assertStringStartsWith('%PDF-', $bytes);
        $this->assertGreaterThanOrEqual(2, preg_match_all('/\/Type\s*\/Page\b/', $bytes));

        // 20. Citizen B cannot access Citizen A's bundle
        $this->actingAs($citizenB)->get(route('simulation.lost-card.bundle.show', $bundle))->assertForbidden();
        $this->actingAs($citizenB)->get(route('simulation.lost-card.bundle.pdf', $bundle))->assertForbidden();

        // 18. Persistence on reload of hub index
        $this->actingAs($citizenA)
            ->get(route('simulation.lost-card.index'))
            ->assertOk()
            ->assertSee($reportA->report_number);
    }

    public function test_15_to_17_lost_card_replacement_journey_verification_otp_photo_and_admin_dashboard(): void
    {
        Storage::fake('local');
        Storage::fake('attachments');

        $citizenA = $this->makeCitizen('طارق عبدالله صالح المقطري');
        $citizenB = $this->makeCitizen('مازن فهد علي السماوي');
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        // Create report + publication for citizen A, and report for citizen B
        $this->actingAs($citizenA)->post(route('simulation.lost-card.police.store'), [
            'citizen_name' => $citizenA->name,
            'residence' => 'عدن - كريتر',
            'loss_date' => now()->subDay()->format('Y-m-d'),
            'loss_location' => 'سوق كريتر',
        ]);
        $reportA = SimulatedPoliceReport::where('citizen_id', $citizenA->id)->firstOrFail();

        $this->actingAs($citizenA)->post(route('simulation.lost-card.publication.store'), [
            'police_report_number' => $reportA->report_number,
            'card_issue_governorate' => 'عدن',
            'phone_number' => '771234567',
            'declaration' => '1',
        ]);
        $pubA = SimulatedPublicationRequest::where('citizen_id', $citizenA->id)->firstOrFail();

        $this->actingAs($citizenB)->post(route('simulation.lost-card.police.store'), [
            'citizen_name' => $citizenB->name,
            'residence' => 'تعز',
            'loss_date' => now()->subDay()->format('Y-m-d'),
            'loss_location' => 'شارع جمال',
        ]);
        $reportB = SimulatedPoliceReport::where('citizen_id', $citizenB->id)->firstOrFail();

        // 16. Reject invalid report number
        $this->actingAs($citizenA)->post(route('citizen.lost-cards.sim.verify-documents'), [
            'citizen_name' => $citizenA->name,
            'phone_number' => '771234567',
            'police_report_number' => 'SIM-POL-2026-404040',
            'publication_register_number' => $pubA->publication_register_number,
        ])->assertSessionHasErrors('police_report_number');

        // 17. Reject mismatched ownership (citizen B trying to use citizen A's numbers)
        $this->actingAs($citizenB)->post(route('citizen.lost-cards.sim.verify-documents'), [
            'citizen_name' => $citizenB->name,
            'phone_number' => '771234567',
            'police_report_number' => $reportA->report_number,
            'publication_register_number' => $pubA->publication_register_number,
        ])->assertSessionHasErrors('police_report_number');

        // Reject bypassing submission directly without OTP verification
        $this->actingAs($citizenA)->post(route('citizen.lost-cards.sim.submit'), [
            'confirm_submission' => '1',
        ])->assertForbidden();

        // 15. Happy path: verify documents -> OTP popup -> verify OTP -> submit photo -> application created
        $verifyResp = $this->actingAs($citizenA)->post(route('citizen.lost-cards.sim.verify-documents'), [
            'citizen_name' => $citizenA->name,
            'phone_number' => '771234567',
            'police_report_number' => $reportA->report_number,
            'publication_register_number' => $pubA->publication_register_number,
        ]);
        $verifyResp->assertRedirect(route('citizen.lost-cards.index'));
        $otp = session('sim_otp_preview');
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $otp);

        // Verify OTP
        $this->actingAs($citizenA)
            ->post(route('citizen.lost-cards.sim.verify-otp'), ['otp_code' => $otp])
            ->assertRedirect(route('citizen.lost-cards.index'));

        // Confirm read-only personal data is rendered on /citizen/lost-cards
        $this->actingAs($citizenA)
            ->get(route('citizen.lost-cards.index'))
            ->assertOk()
            ->assertSee($citizenA->name)
            ->assertSee($reportA->report_number)
            ->assertSee($pubA->publication_register_number);

        // Submit replacement request with a valid portrait (mocking Python face-detector for synthetic test image)
        $this->mock(PhotoQuality::class, function ($mock) {
            $mock->shouldReceive('inspect')->once()->andReturnNull();
        });
        $photo = UploadedFile::fake()->image('portrait.jpg', 600, 750);
        $submitResp = $this->actingAs($citizenA)->post(route('citizen.lost-cards.sim.submit'), [
            'photo' => $photo,
            'confirm_submission' => '1',
        ]);
        $submitResp->assertRedirect();
        $application = CitizenServiceRequest::where('user_id', $citizenA->id)
            ->where('service_code', 'identity-lost')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('submitted', $application->status);
        $this->assertSame($reportA->report_number, $application->request_data['police_report_number']);
        $this->assertSame($pubA->publication_register_number, $application->request_data['publication_register_number']);

        // Admin dashboard shows all sections and supports regeneration + blocks citizens
        $this->actingAs($citizenA)->get(route('admin.simulations.lost-card.index'))->assertForbidden();
        $this->actingAs($admin)
            ->get(route('admin.simulations.lost-card.index'))
            ->assertOk()
            ->assertSee($reportA->report_number)
            ->assertSee($pubA->publication_register_number);

        $this->actingAs($admin)
            ->post(route('admin.simulations.lost-card.publications.regenerate', $pubA))
            ->assertRedirect();
    }
}
