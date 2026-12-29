<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>رسالة جديدة من موقع د. عبد الكريم الشويطر</title>
</head>
<body style="margin:0;padding:24px;background-color:#fcf8f2;font-family:'Tajawal',Tahoma,Arial,sans-serif;color:#4a3e36;direction:rtl;text-align:right;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;background-color:#ffffff;border:1px solid #e6dfd5;border-radius:12px;overflow:hidden;">
        <tr>
            <td style="padding:24px 28px;border-bottom:2px solid #c19b6c;background-color:#f8f4ee;">
                <p style="margin:0;font-size:13px;font-weight:700;color:#8c7c70;">
                    موقع د. عبد الكريم الشويطر &middot; رسالة تواصل جديدة
                </p>
                <h1 style="margin:8px 0 0;font-size:22px;line-height:1.4;color:#5c4033;">
                    رسالة من {{ $senderName }}
                </h1>
            </td>
        </tr>
        <tr>
            <td style="padding:24px 28px;">
                <p style="margin:0 0 8px;font-size:14px;color:#4a3e36;">
                    <strong style="color:#5c4033;">المرسل:</strong> {{ $senderName }}
                </p>
                <p style="margin:0 0 8px;font-size:14px;color:#4a3e36;">
                    <strong style="color:#5c4033;">البريد الإلكتروني:</strong>
                    <span dir="ltr">{{ $senderEmail }}</span>
                </p>
                <p style="margin:0 0 20px;font-size:13px;color:#8c7c70;">
                    <strong style="color:#5c4033;">تاريخ الإرسال:</strong>
                    <span dir="ltr">{{ $submittedAtFormatted }}</span>
                </p>
                <div style="padding:16px 18px;background-color:#fcf8f2;border:1px solid #e6dfd5;border-radius:8px;font-size:15px;line-height:1.8;color:#2b2520;white-space:pre-line;">{{ $inquiryMessage }}</div>
                <p style="margin:20px 0 0;font-size:12px;color:#8c7c70;">
                    يمكنك الرد مباشرة على هذه الرسالة للتواصل مع {{ $senderName }}. رقم المرجع:
                    <span dir="ltr">{{ $inquiryId }}</span>
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
