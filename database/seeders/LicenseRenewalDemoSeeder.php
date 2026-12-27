<?php

namespace Database\Seeders;

use App\Models\CitizenDocument;
use App\Models\CitizenVehicle;
use App\Models\GovernmentService;
use App\Models\Institution;
use App\Models\MedicalExam;
use App\Models\MockWalletAccount;
use App\Models\TrafficViolation;
use App\Models\User;
use App\Services\Payment\MockWalletAccountService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LicenseRenewalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $nationalId = '010199505050';
        $email = 'renewal.demo@e-issuance.test';
        $password = 'Demo@12345';

        $person = DB::table('mock_civil_persons')->where('national_id', $nationalId)->first();
        if (! $person) {
            $personId = DB::table('mock_civil_persons')->insertGetId([
                'fixture_key' => 'license-renewal-demo-01',
                'family_role' => 'head',
                'national_id' => $nationalId,
                'name' => 'خالد منصور علي التجريبي',
                'father_name' => 'منصور علي',
                'mother_name' => 'سعاد محمد',
                'gender' => 'ذكر',
                'birth_date' => '1995-03-20',
                'birth_place' => 'صنعاء',
                'nationality' => 'اليمنية',
                'phone' => '775550505',
                'complete' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $personId = $person->id;
        }

        $citizen = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'خالد منصور علي التجريبي',
                'username' => 'renewal_demo',
                'password' => Hash::make($password),
                'role' => 'citizen',
                'is_active' => true,
                'phone' => '775550505',
                'national_id' => $nationalId,
                'mock_person_id' => $personId,
                'nationality' => 'اليمنية',
                'national_address' => 'صنعاء - حي حدة - شارع الخمسين',
            ]
        );

        $citizen->forceFill([
            'is_active' => true,
            'phone' => '775550505',
            'national_id' => $nationalId,
            'mock_person_id' => $personId,
        ])->save();

        // محافظ جيب وجوالي تجريبية برصيد كافٍ لسداد المخالفات ورسوم التجديد
        $wallets = app(MockWalletAccountService::class);
        foreach ([MockWalletAccount::TYPE_JAIB, MockWalletAccount::TYPE_JAWALI] as $type) {
            $acc = $wallets->ensureForCitizen($citizen, $type, '775550505');
            if ((float) $acc->balance < 30000) {
                $acc->forceFill(['balance' => '50000.00', 'status' => 'active'])->save();
            }
        }

        // رخصة قيادة سابقة مؤهلة للتجديد (تنتهي خلال 45 يومًا)
        $service = GovernmentService::where('code', 'license-renewal')->first()
            ?? GovernmentService::where('code', 'license-first-issue')->first();

        if ($service && ! $citizen->documents()->where('document_type_code', 'driving_license')->where('status', 'active')->exists()) {
            $adminId = User::where('role', 'admin')->value('id') ?? $citizen->id;
            (new CitizenDocument)->forceFill([
                'user_id' => $citizen->id,
                'government_service_id' => $service->id,
                'document_type' => 'رخصة القيادة',
                'document_type_code' => 'driving_license',
                'document_number' => 'DL-2021-77550505',
                'status' => 'active',
                'issued_at' => today()->subYears(5),
                'expires_at' => today()->addDays(45),
                'issued_by' => $adminId,
                'issued_recorded_at' => now()->subYears(5),
                'holder_snapshot' => [
                    'name' => $citizen->name,
                    'national_id' => $nationalId,
                    'license_class' => 'خصوصي',
                    'blood_group' => 'O+',
                    'nationality' => 'اليمنية',
                ],
                'workflow_version' => 0,
            ])->save();
        }

        // مركبة ومخالفتان مروريتان غير مسددتين للتجربة
        $vehicle = CitizenVehicle::firstOrCreate(
            ['user_id' => $citizen->id, 'plate_number' => '1-45290'],
            [
                'vehicle_type' => 'صالون',
                'make_model' => 'تويوتا كورولا 2021',
                'year' => 2021,
                'color' => 'أبيض',
                'status' => 'active',
            ]
        );

        TrafficViolation::firstOrCreate(
            ['user_id' => $citizen->id, 'violation_number' => 'TRV-2026-50501'],
            [
                'citizen_vehicle_id' => $vehicle->id,
                'description' => 'تجاوز السرعة المقررة داخل المدينة',
                'amount' => '3000.00',
                'currency' => 'ريال يمني',
                'violation_date' => today()->subDays(18),
                'location' => 'صنعاء - شارع الستين',
                'status' => 'unpaid',
            ]
        );

        TrafficViolation::firstOrCreate(
            ['user_id' => $citizen->id, 'violation_number' => 'TRV-2026-50502'],
            [
                'citizen_vehicle_id' => $vehicle->id,
                'description' => 'عدم ربط حزام الأمان',
                'amount' => '1500.00',
                'currency' => 'ريال يمني',
                'violation_date' => today()->subDays(7),
                'location' => 'صنعاء - جولة المصباحي',
                'status' => 'unpaid',
            ]
        );

        // فحص طبي إلكتروني معتمد ولائق (صالح لمدة 90 يومًا)
        $institution = Institution::firstOrCreate(
            ['code' => 'MED-SANAA-DEMO'],
            [
                'type' => 'medical',
                'name' => 'المركز الطبي المروري المعتمد - صنعاء (تجريبي)',
                'city' => 'صنعاء',
                'is_active' => true,
            ]
        );

        $doctor = User::where('role', 'doctor')->first()
            ?? User::where('role', 'admin')->first()
            ?? $citizen;

        if (! MedicalExam::where('national_id', $nationalId)->where('status', 'approved')->where('outcome', 'fit')->exists()) {
            MedicalExam::create([
                'institution_id' => $institution->id,
                'person_id' => $personId,
                'national_id' => $nationalId,
                'examiner_id' => $doctor->id,
                'examiner_name' => $doctor->name,
                'upper_limbs' => 'normal',
                'lower_limbs' => 'normal',
                'disability' => 'none',
                'vision' => 'normal',
                'uses_glasses' => false,
                'hearing' => 'normal',
                'psychological' => 'normal',
                'physical' => 'normal',
                'outcome' => 'fit',
                'status' => 'approved',
                'examined_at' => today()->subDays(3),
                'approved_at' => now()->subDays(3),
                'approved_by' => $doctor->id,
            ]);
        }
    }
}
