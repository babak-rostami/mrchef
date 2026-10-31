<!doctype html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>فعال‌سازی ایمیل</title>
</head>

<body style="margin:0;padding:0;background-color:#f3f4f6;direction:rtl;text-align:right;font-family:Tahoma,'Segoe UI',Arial,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f3f4f6;">
        <tr>
            <td align="center" style="padding:24px 12px;">

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                    style="max-width:560px;background-color:#ffffff;border-radius:16px;overflow:hidden;">

                    {{-- هدر --}}
                    <tr>
                        <td align="center"
                            style="background-color:#059669;padding:20px 24px;color:#ffffff;font-size:20px;font-weight:bold;">
                            آشپزی با بهنام
                        </td>
                    </tr>

                    {{-- متن اصلی --}}
                    <tr>
                        <td style="padding:28px 24px 8px 24px;color:#374151;font-size:15px;line-height:2;">
                            <h1 style="margin:0 0 16px 0;font-size:22px;color:#111827;">فعال‌سازی ایمیل</h1>
                            <p style="margin:0 0 12px 0;">سلام {{ $name }} عزیز،</p>
                            <p style="margin:0;">
                                برای امنیت حساب کاربری و دریافت اطلاعیه‌ها، لازم است ایمیل خود را تأیید کنید.
                                برای این کار روی دکمه‌ی زیر کلیک کنید.
                            </p>
                        </td>
                    </tr>

                    {{-- دکمه --}}
                    <tr>
                        <td align="center" style="padding:20px 24px 24px 24px;">
                            <a href="{{ $url }}" target="_blank"
                                style="display:inline-block;background-color:#059669;color:#ffffff;text-decoration:none;font-size:18px;font-weight:bold;padding:16px 48px;border-radius:12px;">
                                تأیید ایمیل
                            </a>
                        </td>
                    </tr>

                    {{-- لینک جایگزین --}}
                    <tr>
                        <td style="padding:0 24px 8px 24px;color:#4b5563;font-size:14px;line-height:2;">
                            <p style="margin:0 0 8px 0;">
                                اگر دکمه فعال‌سازی کار نکرد، لینک زیر را در مرورگر خود کپی کنید.
                            </p>
                            <p
                                style="margin:0;padding:12px;direction:ltr;text-align:left;word-break:break-all;background-color:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;font-size:13px;line-height:1.7;color:#2563eb;">
                                {{ $url }}
                            </p>
                        </td>
                    </tr>

                    {{-- توضیحات پایانی --}}
                    <tr>
                        <td style="padding:16px 24px 24px 24px;color:#6b7280;font-size:13px;line-height:2;">
                            <p style="margin:0 0 6px 0;">این لینک تا {{ $expireMinutes }} دقیقه معتبر است.</p>
                            <p style="margin:0;">اگر شما این درخواست را ثبت نکرده‌اید، این ایمیل را نادیده بگیرید.</p>
                        </td>
                    </tr>

                    <tr>
                        <td align="center"
                            style="padding:16px 24px;border-top:1px solid #e5e7eb;color:#9ca3af;font-size:12px;">
                            آشپزی با بهنام
                        </td>
                    </tr>
                </table>

            </td>
        </tr>
    </table>
</body>

</html>
