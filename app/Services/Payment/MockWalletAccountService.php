<?php

namespace App\Services\Payment;

use App\Models\MockWalletAccount;
use App\Models\MockWalletPayment;
use App\Models\MockWalletTransaction;
use App\Models\User;
use App\Services\Oversight\AuditTrail;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MockWalletAccountService
{
    public const DEFAULT_INITIAL_BALANCE = '50000.00';

    public const MAX_DEMO_TOPUP = 500000.00;

    /**
     * إرجاع أو إنشاء حساب محفظة تجريبية خاص بالمواطن فقط (معزول عن بقية المواطنين)
     */
    public function ensureForCitizen(User $citizen, string $walletType, ?string $preferredPhone = null): MockWalletAccount
    {
        $walletType = strtolower($walletType);
        if (! in_array($walletType, [MockWalletAccount::TYPE_JAIB, MockWalletAccount::TYPE_JAWALI], true)) {
            throw ValidationException::withMessages(['wallet_type' => 'نوع المحفظة غير مدعوم.']);
        }

        $existing = MockWalletAccount::where('user_id', $citizen->id)
            ->where('wallet_type', $walletType)
            ->first();

        if ($existing) {
            return $existing;
        }

        $normalized = MockPaymentGateway::normalizePhone($preferredPhone ?: $citizen->phone);
        if ($normalized === '') {
            $normalized = '77'.str_pad((string) ($citizen->id % 10000000), 7, '0', STR_PAD_LEFT);
        }

        // ضمان عدم تعارض رقم الهاتف مع حساب مواطن آخر أو حساب اختباري سابق
        if (MockWalletAccount::where('wallet_type', $walletType)->where('phone_number', $normalized)->exists()) {
            $normalized = '77'.str_pad((string) (($citizen->id * 7919) % 10000000), 7, '0', STR_PAD_LEFT);
            while (MockWalletAccount::where('wallet_type', $walletType)->where('phone_number', $normalized)->exists()) {
                $normalized = '77'.random_int(1000000, 9999999);
            }
        }

        $prefix = $walletType === MockWalletAccount::TYPE_JAIB ? 'JB' : 'JW';
        $accountNumber = $prefix.'-'.$citizen->id.'-'.strtoupper(Str::random(6));

        try {
            return DB::transaction(function () use ($citizen, $walletType, $accountNumber, $normalized) {
                $account = MockWalletAccount::create([
                    'user_id' => $citizen->id,
                    'wallet_type' => $walletType,
                    'account_number' => $accountNumber,
                    'phone_number' => $normalized,
                    'holder_name' => $citizen->name,
                    'balance' => self::DEFAULT_INITIAL_BALANCE,
                    'currency' => 'ريال يمني',
                    'status' => MockWalletAccount::STATUS_ACTIVE,
                    'is_demo_preset' => false,
                    'notes' => 'حساب محفظة تجريبي مُنشأ تلقائيًا لاختبار الدفع الإلكتروني.',
                ]);

                MockWalletTransaction::create([
                    'mock_wallet_account_id' => $account->id,
                    'type' => MockWalletTransaction::TYPE_TOPUP,
                    'amount' => self::DEFAULT_INITIAL_BALANCE,
                    'balance_before' => '0.00',
                    'balance_after' => self::DEFAULT_INITIAL_BALANCE,
                    'currency' => $account->currency,
                    'reference' => 'INIT-'.date('Ymd').'-'.strtoupper(Str::random(8)),
                    'description' => 'رصيد افتتاحي تجريبي للمحفظة',
                    'actor_id' => $citizen->id,
                    'created_at' => now(),
                ]);

                return $account;
            });
        } catch (QueryException $e) {
            return MockWalletAccount::where('user_id', $citizen->id)
                ->where('wallet_type', $walletType)
                ->firstOrFail();
        }
    }

    /**
     * التحقق من ملكية المواطن للمحفظة (منع الوصول إلى محافظ المواطنين الآخرين)
     */
    public function resolveOwnedAccount(User $citizen, string $walletType, ?int $accountId = null, ?string $preferredPhone = null): MockWalletAccount
    {
        $walletType = strtolower($walletType);

        if ($accountId !== null) {
            $account = MockWalletAccount::whereKey($accountId)->first();
            if (! $account || $account->user_id !== $citizen->id) {
                abort(403, 'لا يمكنك الوصول إلى محفظة تخص مستخدمًا آخر.');
            }
            if ($account->wallet_type !== $walletType) {
                throw ValidationException::withMessages(['wallet_type' => 'المحفظة المختارة لا تطابق نوع المزود المحدد.']);
            }

            return $account;
        }

        return $this->ensureForCitizen($citizen, $walletType, $preferredPhone);
    }

    /**
     * خصم ذري من المحفظة داخل معاملة قاعدة بيانات وقفل صف
     */
    public function debitLocked(
        MockWalletAccount $account,
        string $amount,
        MockWalletPayment $payment,
        User $actor,
        string $description
    ): MockWalletTransaction {
        $locked = MockWalletAccount::whereKey($account->id)->lockForUpdate()->firstOrFail();

        if (! $locked->isActive()) {
            throw ValidationException::withMessages([
                'wallet' => 'حساب المحفظة التجريبية غير نشط ('.$locked->statusLabel().') ولا يمكن الخصم منه.',
            ]);
        }

        $formattedAmount = number_format((float) $amount, 2, '.', '');
        if (bccomp($formattedAmount, '0.00', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'مبلغ الخصم غير صالح.']);
        }

        if (bccomp((string) $locked->balance, $formattedAmount, 2) < 0) {
            throw ValidationException::withMessages([
                'balance' => "رصيد المحفظة غير كافٍ. الرصيد المتاح: {$locked->balance} {$locked->currency}، والمطلوب: {$formattedAmount} {$locked->currency}.",
            ]);
        }

        $before = number_format((float) $locked->balance, 2, '.', '');
        $after = bcsub($before, $formattedAmount, 2);

        $locked->forceFill(['balance' => $after])->save();

        return MockWalletTransaction::create([
            'mock_wallet_account_id' => $locked->id,
            'mock_wallet_payment_id' => $payment->id,
            'type' => MockWalletTransaction::TYPE_DEBIT,
            'amount' => $formattedAmount,
            'balance_before' => $before,
            'balance_after' => $after,
            'currency' => $locked->currency,
            'reference' => 'DEB-'.date('Ymd').'-'.strtoupper(Str::random(8)),
            'description' => $description,
            'actor_id' => $actor->id,
            'created_at' => now(),
        ]);
    }

    /**
     * استرداد ذري إلى رصيد المحفظة داخل معاملة قاعدة بيانات وقفل صف
     */
    public function refundLocked(
        MockWalletAccount $account,
        string $amount,
        MockWalletPayment $payment,
        User $actor,
        string $description
    ): MockWalletTransaction {
        $locked = MockWalletAccount::whereKey($account->id)->lockForUpdate()->firstOrFail();

        $formattedAmount = number_format((float) $amount, 2, '.', '');
        $before = number_format((float) $locked->balance, 2, '.', '');
        $after = bcadd($before, $formattedAmount, 2);

        $locked->forceFill(['balance' => $after])->save();

        return MockWalletTransaction::create([
            'mock_wallet_account_id' => $locked->id,
            'mock_wallet_payment_id' => $payment->id,
            'type' => MockWalletTransaction::TYPE_REFUND,
            'amount' => $formattedAmount,
            'balance_before' => $before,
            'balance_after' => $after,
            'currency' => $locked->currency,
            'reference' => 'RFT-'.date('Ymd').'-'.strtoupper(Str::random(8)),
            'description' => $description,
            'actor_id' => $actor->id,
            'created_at' => now(),
        ]);
    }

    /**
     * شحن رصيد تجريبي (للمواطن في محفظته الخاصة أو للإدارة)
     */
    public function topUp(
        MockWalletAccount $account,
        string|float $amount,
        User $actor,
        ?string $description = null
    ): MockWalletTransaction {
        $formattedAmount = number_format((float) $amount, 2, '.', '');
        if ((float) $formattedAmount <= 0 || (float) $formattedAmount > self::MAX_DEMO_TOPUP) {
            throw ValidationException::withMessages([
                'amount' => 'يجب أن يكون مبلغ الشحن التجريبي بين 1 و '.number_format(self::MAX_DEMO_TOPUP, 0).' ريال يمني.',
            ]);
        }

        if ($actor->role !== 'admin' && $account->user_id !== $actor->id) {
            abort(403, 'غير مصرح لك بشحن محفظة مستخدم آخر.');
        }

        return DB::transaction(function () use ($account, $formattedAmount, $actor, $description) {
            $locked = MockWalletAccount::whereKey($account->id)->lockForUpdate()->firstOrFail();
            $before = number_format((float) $locked->balance, 2, '.', '');
            $after = bcadd($before, $formattedAmount, 2);

            $locked->forceFill(['balance' => $after])->save();

            $tx = MockWalletTransaction::create([
                'mock_wallet_account_id' => $locked->id,
                'type' => MockWalletTransaction::TYPE_TOPUP,
                'amount' => $formattedAmount,
                'balance_before' => $before,
                'balance_after' => $after,
                'currency' => $locked->currency,
                'reference' => 'TOP-'.date('Ymd').'-'.strtoupper(Str::random(8)),
                'description' => $description ?: 'شحن رصيد تجريبي للاختبار',
                'actor_id' => $actor->id,
                'created_at' => now(),
            ]);

            app(AuditTrail::class)->record(
                'mock_wallet.topup',
                MockWalletAccount::class,
                $locked->id,
                $actor,
                changes: ['amount' => $formattedAmount, 'balance_after' => $after]
            );

            return $tx;
        });
    }

    /**
     * تحديث حالة المحفظة التجريبية (نشط / مجمّد / موقوف) من قِبل الإدارة
     */
    public function updateStatus(MockWalletAccount $account, string $status, User $actor): MockWalletAccount
    {
        abort_unless($actor->role === 'admin' && $actor->is_active, 403);
        if (! in_array($status, [MockWalletAccount::STATUS_ACTIVE, MockWalletAccount::STATUS_FROZEN, MockWalletAccount::STATUS_SUSPENDED], true)) {
            throw ValidationException::withMessages(['status' => 'حالة المحفظة غير صالحة.']);
        }

        return DB::transaction(function () use ($account, $status, $actor) {
            $locked = MockWalletAccount::whereKey($account->id)->lockForUpdate()->firstOrFail();
            $old = $locked->status;
            $locked->forceFill(['status' => $status])->save();

            app(AuditTrail::class)->record(
                'mock_wallet.status_updated',
                MockWalletAccount::class,
                $locked->id,
                $actor,
                changes: ['from' => $old, 'to' => $status]
            );

            return $locked;
        });
    }
}
