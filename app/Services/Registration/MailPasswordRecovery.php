<?php

namespace App\Services\Registration;

use App\Models\User;
use App\Services\Oversight\AuditTrail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Testing\Fakes\MailFake;
use Illuminate\Support\Testing\Fakes\NotificationFake;

class MailPasswordRecovery
{
    public static function enabled(): bool
    {
        if (LocalPasswordRecovery::enabled() || config('auth.mail_password_recovery') !== true) {
            return false;
        }

        if (Mail::getFacadeRoot() instanceof MailFake || Notification::getFacadeRoot() instanceof NotificationFake) {
            return true;
        }

        $mailer = (string) config('mail.default');

        return $mailer !== '' && ! in_array($mailer, ['log', 'array'], true);
    }

    public function sendLink(string $email): void
    {
        abort_unless(self::enabled(), 404);

        $matches = User::where('email', $email)->where('is_active', true)->limit(2)->get();
        if ($matches->count() !== 1) {
            return;
        }

        $user = $matches->sole();
        $broker = Password::broker();
        if ($broker->getRepository()->recentlyCreatedToken($user)) {
            return;
        }

        $status = $broker->sendResetLink(['email' => $user->email, 'is_active' => true]);
        if ($status === Password::RESET_LINK_SENT) {
            app(AuditTrail::class)->record('account.password_reset_link_sent', 'user', $user->id, $user);
        }
    }
}
