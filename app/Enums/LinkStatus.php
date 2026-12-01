<?php

namespace App\Enums;

/**
 * نتیجه‌ی تلاش برای تایید اتصال حساب (MessengerLinkService::confirm).
 */
enum LinkStatus: string
{
    /** اتصال تازه یا تغییر حساب با موفقیت ثبت شد */
    case Linked = 'linked';

    /** همین حساب از قبل به همین کاربر متصل بود؛ چیزی ثبت یا تکرار نشد */
    case AlreadyLinked = 'already_linked';

    case InvalidToken = 'invalid_token';
    case ChatTaken = 'chat_taken';
}
