<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * ایمیل فعال‌سازی. توکن، امضا و زمان اعتبار لینک رو کاملاً خود لاراول می‌سازه
 * (VerifyEmail::verificationUrl → temporarySignedRoute('verification.verify'))؛
 * این کلاس فقط ظاهر ایمیل رو عوض می‌کنه.
 *
 * مدت اعتبار لینک: config('auth.verification.expire') (دقیقه)
 */
class VerifyEmailNotification extends VerifyEmail
{
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('فعال‌سازی ایمیل')
            ->view(
                ['emails.auth.verify-email', 'emails.auth.verify-email-text'],
                [
                    'name' => $notifiable->name,
                    'url' => $this->verificationUrl($notifiable),
                    'expireMinutes' => (int) config('auth.verification.expire', 60),
                ]
            );
    }
}
