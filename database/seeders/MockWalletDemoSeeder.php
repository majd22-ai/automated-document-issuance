<?php

namespace Database\Seeders;

use App\Models\MockWalletAccount;
use Illuminate\Database\Seeder;

class MockWalletDemoSeeder extends Seeder
{
    public function run(): void
    {
        $presets = [
            [
                'wallet_type' => MockWalletAccount::TYPE_JAIB,
                'account_number' => 'JB-DEMO-771000001',
                'phone_number' => '771000001',
                'holder_name' => 'حساب اختبار جيب (رصيد مرتفع)',
                'balance' => '50000.00',
                'currency' => 'ريال يمني',
                'status' => MockWalletAccount::STATUS_ACTIVE,
                'is_demo_preset' => true,
                'notes' => 'حساب تجريبي جاهز لاختبار نجاح السداد عبر محفظة جيب.',
            ],
            [
                'wallet_type' => MockWalletAccount::TYPE_JAIB,
                'account_number' => 'JB-DEMO-771000002',
                'phone_number' => '771000002',
                'holder_name' => 'حساب اختبار جيب (رصيد منخفض)',
                'balance' => '500.00',
                'currency' => 'ريال يمني',
                'status' => MockWalletAccount::STATUS_ACTIVE,
                'is_demo_preset' => true,
                'notes' => 'حساب تجريبي لاختبار رفض العملية لعدم كفاية الرصيد.',
            ],
            [
                'wallet_type' => MockWalletAccount::TYPE_JAIB,
                'account_number' => 'JB-DEMO-771000003',
                'phone_number' => '771000003',
                'holder_name' => 'حساب اختبار جيب (مجمّد)',
                'balance' => '15000.00',
                'currency' => 'ريال يمني',
                'status' => MockWalletAccount::STATUS_FROZEN,
                'is_demo_preset' => true,
                'notes' => 'حساب تجريبي لاختبار رفض العملية بسبب تجميد المحفظة.',
            ],
            [
                'wallet_type' => MockWalletAccount::TYPE_JAWALI,
                'account_number' => 'JW-DEMO-772000001',
                'phone_number' => '772000001',
                'holder_name' => 'حساب اختبار جوالي (رصيد مرتفع)',
                'balance' => '50000.00',
                'currency' => 'ريال يمني',
                'status' => MockWalletAccount::STATUS_ACTIVE,
                'is_demo_preset' => true,
                'notes' => 'حساب تجريبي جاهز لاختبار نجاح السداد عبر محفظة جوالي.',
            ],
            [
                'wallet_type' => MockWalletAccount::TYPE_JAWALI,
                'account_number' => 'JW-DEMO-772000002',
                'phone_number' => '772000002',
                'holder_name' => 'حساب اختبار جوالي (رصيد منخفض)',
                'balance' => '500.00',
                'currency' => 'ريال يمني',
                'status' => MockWalletAccount::STATUS_ACTIVE,
                'is_demo_preset' => true,
                'notes' => 'حساب تجريبي لاختبار رفض العملية لعدم كفاية الرصيد.',
            ],
            [
                'wallet_type' => MockWalletAccount::TYPE_JAWALI,
                'account_number' => 'JW-DEMO-772000003',
                'phone_number' => '772000003',
                'holder_name' => 'حساب اختبار جوالي (مجمّد)',
                'balance' => '15000.00',
                'currency' => 'ريال يمني',
                'status' => MockWalletAccount::STATUS_FROZEN,
                'is_demo_preset' => true,
                'notes' => 'حساب تجريبي لاختبار رفض العملية بسبب تجميد المحفظة.',
            ],
        ];

        foreach ($presets as $preset) {
            MockWalletAccount::firstOrCreate(
                [
                    'wallet_type' => $preset['wallet_type'],
                    'phone_number' => $preset['phone_number'],
                ],
                $preset
            );
        }
    }
}
