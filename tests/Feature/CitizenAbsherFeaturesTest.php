<?php

namespace Tests\Feature;

use App\Models\CitizenDependent;
use App\Models\CitizenDocument;
use App\Models\CitizenVehicle;
use App\Models\TrafficViolation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CitizenAbsherFeaturesTest extends TestCase
{
    public function test_dashboard_expiring_docs_contact_update_dependents_vehicles_violations_and_qr(): void
    {
        if (DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Isolated database required');
        }
        $this->artisan('migrate')->assertSuccessful();

        $citizen = User::factory()->create([
            'role' => 'citizen',
            'name' => 'أحمد صالح محمد',
            'username' => '99010000999',
            'national_id' => '99010000999',
            'phone' => '777111222',
            'nationality' => 'يمني',
            'national_address' => 'صنعاء - السبعين',
        ]);

        // Expiring document within 90 days
        $doc = $citizen->documents()->create([
            'document_type' => 'جواز سفر',
            'document_type_code' => 'passport',
            'document_number' => 'PP-2026-888111',
            'status' => 'active',
            'issued_at' => today()->subYears(4),
            'expires_at' => today()->addDays(30),
        ]);

        // 1. Dashboard shows expiring document & quick links
        $this->actingAs($citizen)->get(route('citizen.dashboard'))
            ->assertOk()
            ->assertSee('PP-2026-888111')
            ->assertSee('وثائق اقترب تاريخ انتهائها')
            ->assertSee('الوثائق الرقمية QR');

        // 2. Citizen contact update saves phone, email, nationality, national_address
        $this->actingAs($citizen)->patch(route('citizen.contact.update'), [
            'email' => 'ahmed.updated@example.test',
            'phone' => '777999888',
            'nationality' => 'يمني',
            'national_address' => 'عدن - خور مكسر',
        ])->assertRedirect(route('profile.edit'));

        $citizen->refresh();
        $this->assertSame('ahmed.updated@example.test', $citizen->email);
        $this->assertSame('777999888', $citizen->phone);
        $this->assertSame('عدن - خور مكسر', $citizen->national_address);

        // 3. Dependents: add and delete
        $this->actingAs($citizen)->post(route('citizen.family.dependents.store'), [
            'full_name' => 'خالد أحمد صالح',
            'relation' => 'ابن',
            'identity_number' => 'DEP-100200',
            'birth_date' => '2018-05-10',
            'nationality' => 'يمني',
            'document_type' => 'شهادة ميلاد',
            'document_expiry' => '2030-05-10',
        ])->assertRedirect(route('citizen.family'));

        $dependent = CitizenDependent::where('user_id', $citizen->id)->firstOrFail();
        $this->actingAs($citizen)->get(route('citizen.family'))
            ->assertOk()
            ->assertSee('خالد أحمد صالح');

        $this->actingAs($citizen)->delete(route('citizen.family.dependents.destroy', $dependent->id))
            ->assertRedirect(route('citizen.family'));
        $this->assertDatabaseMissing('citizen_dependents', ['id' => $dependent->id]);

        // 4. Vehicles & Traffic Violations: add vehicle and pay violation
        $this->actingAs($citizen)->post(route('citizen.vehicles.store'), [
            'plate_number' => '1-55443',
            'vehicle_type' => 'خصوصي',
            'make_model' => 'تويوتا كامري',
            'year' => 2021,
            'registration_expiry' => today()->addYear()->toDateString(),
        ])->assertRedirect(route('citizen.vehicles'));

        $vehicle = CitizenVehicle::where('user_id', $citizen->id)->firstOrFail();
        $violation = TrafficViolation::create([
            'user_id' => $citizen->id,
            'citizen_vehicle_id' => $vehicle->id,
            'violation_number' => 'VIO-9001',
            'description' => 'تجاوز السرعة المقررة',
            'amount' => '10000.00',
            'currency' => 'ريال يمني',
            'violation_date' => today()->subDays(2)->toDateString(),
            'location' => 'شارع الستين',
            'status' => 'unpaid',
        ]);

        $this->actingAs($citizen)->post(route('citizen.vehicles.violations.pay', $violation->id))
            ->assertRedirect(route('citizen.vehicles'));

        $violation->refresh();
        $this->assertSame('paid', $violation->status);
        $this->assertNotNull($violation->receipt_reference);

        $this->actingAs($citizen)->get(route('citizen.vehicles'))
            ->assertOk()
            ->assertSee('1-55443')
            ->assertSee($violation->receipt_reference);

        // 5. Digital Documents Wallet renders SVG QR codes
        $this->actingAs($citizen)->get(route('citizen.digital-documents'))
            ->assertOk()
            ->assertSee('PP-2026-888111')
            ->assertSee('data:image/svg+xml;base64,');

        // 6. Reports page & Unified Verification Portal
        $this->actingAs($citizen)->get(route('citizen.reports'))
            ->assertOk()
            ->assertSee('PP-2026-888111');

        $this->post(route('public.verify.submit'), ['code' => 'PP-2026-888111'])
            ->assertOk()
            ->assertSee('الوثيقة موثقة وسارية المفعول');
    }
}
