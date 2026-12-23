<?php

namespace Database\Seeders;

use App\Models\Institution;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Non-destructive, idempotent seeder for the simulated partner institutions
 * and staff accounts across medical, theory, practical, and traffic roles.
 */
class LicenseEcosystemSeeder extends Seeder
{
    public const DEFAULT_PASSWORD = 'Partner123!';

    public function run(): void
    {
        $institutions = [
            ['code' => 'MED-CENTRAL', 'type' => 'medical', 'name' => 'المستشفى المركزي التجريبي', 'city' => 'صنعاء'],
            ['code' => 'MED-CITY', 'type' => 'medical', 'name' => 'مستشفى المدينة التجريبي', 'city' => 'عدن'],
            ['code' => 'MED-TRAFFIC', 'type' => 'medical', 'name' => 'المركز الطبي المروري التجريبي', 'city' => 'صنعاء'],
            ['code' => 'THY-MAIN', 'type' => 'theory_center', 'name' => 'مركز الاختبار النظري المركزي التجريبي', 'city' => 'صنعاء'],
            ['code' => 'THY-EAST', 'type' => 'theory_center', 'name' => 'مركز الاختبار النظري الشرقي التجريبي', 'city' => 'تعز'],
            ['code' => 'PRC-MAIN', 'type' => 'practical_center', 'name' => 'مركز اختبار القيادة العملي المركزي التجريبي', 'city' => 'صنعاء'],
            ['code' => 'PRC-SOUTH', 'type' => 'practical_center', 'name' => 'مركز اختبار القيادة العملي الجنوبي التجريبي', 'city' => 'عدن'],
        ];

        $map = [];
        foreach ($institutions as $row) {
            $inst = Institution::updateOrCreate(['code' => $row['code']], $row + ['is_active' => true]);
            $map[$row['code']] = $inst->id;
        }

        $accounts = [
            ['email' => 'doctor.central@partners.local', 'username' => 'doctor_central', 'name' => 'د. سالم محمد العواضي', 'role' => 'doctor', 'institution_id' => $map['MED-CENTRAL']],
            ['email' => 'doctor.city@partners.local', 'username' => 'doctor_city', 'name' => 'د. نبيلة علي الأصبحي', 'role' => 'doctor', 'institution_id' => $map['MED-CITY']],
            ['email' => 'doctor.traffic@partners.local', 'username' => 'doctor_traffic', 'name' => 'د. طارق يحيى الشرعبي', 'role' => 'doctor', 'institution_id' => $map['MED-TRAFFIC']],
            ['email' => 'medical.manager@partners.local', 'username' => 'medical_manager', 'name' => 'د. عبدالكريم الحداد (مدير الجهة الطبية)', 'role' => 'medical_manager', 'institution_id' => $map['MED-CENTRAL']],
            ['email' => 'theory.examiner@partners.local', 'username' => 'theory_examiner', 'name' => 'أ. فهد صالح المتوكل', 'role' => 'theory_examiner', 'institution_id' => $map['THY-MAIN']],
            ['email' => 'theory.manager@partners.local', 'username' => 'theory_manager', 'name' => 'أ. جمال الدين السقاف (مدير مركز النظري)', 'role' => 'exam_center_manager', 'institution_id' => $map['THY-MAIN']],
            ['email' => 'practical.examiner@partners.local', 'username' => 'practical_examiner', 'name' => 'ك. ماجد حسين الصبري', 'role' => 'practical_examiner', 'institution_id' => $map['PRC-MAIN']],
            ['email' => 'practical.manager@partners.local', 'username' => 'practical_manager', 'name' => 'ك. وليد ناصر اليافعي (مدير مركز العملي)', 'role' => 'exam_center_manager', 'institution_id' => $map['PRC-MAIN']],
            ['email' => 'traffic.officer@partners.local', 'username' => 'traffic_officer', 'name' => 'الملازم عادل عبدالله السماوي', 'role' => 'traffic_officer', 'institution_id' => null],
            ['email' => 'license.head@partners.local', 'username' => 'license_head', 'name' => 'العقيد منصور أحمد الشيباني (رئيس قسم الرخص)', 'role' => 'license_head', 'institution_id' => null],
        ];

        $hash = Hash::make(self::DEFAULT_PASSWORD);
        foreach ($accounts as $acc) {
            $user = User::where('email', $acc['email'])->first() ?? new User;
            $user->forceFill([
                'name' => $acc['name'],
                'username' => $acc['username'],
                'email' => $acc['email'],
                'role' => $acc['role'],
                'institution_id' => $acc['institution_id'],
                'is_active' => true,
                'email_verified_at' => $user->email_verified_at ?? now(),
                'password' => $user->exists ? $user->password : $hash,
            ])->save();
        }
    }
}
