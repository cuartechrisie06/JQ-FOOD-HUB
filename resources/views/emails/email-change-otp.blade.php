<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Confirm Your Email Change - JQ Food Hub</title>
</head>
<body style="margin:0;padding:24px;background:#fffdf5;font-family:Arial,Helvetica,sans-serif;color:#171717;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #edece6;border-radius:12px;overflow:hidden;">
        <tr>
            <td style="background:#f7c948;padding:20px 24px;border-bottom:3px solid #171717;">
                <strong style="font-size:20px;color:#171717;">JQ Food Hub</strong>
                <div style="font-size:12px;color:#2b2b2b;margin-top:2px;">Mankilam, Tagum City</div>
            </td>
        </tr>
        <tr>
            <td style="padding:28px 24px;">
                <h1 style="margin:0 0 12px;font-size:20px;color:#171717;">Confirm your new email address</h1>
                <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#444444;">
                    Hello {{ $fullName }},<br>
                    Use the 6-digit verification code below to confirm changing your JQ Food Hub account email to <strong>{{ $newEmail }}</strong>:
                </p>

                <div style="margin:24px 0;padding:18px;background:#fff9db;border:2px dashed #e0b034;border-radius:10px;text-align:center;">
                    <span style="font-size:32px;font-weight:800;letter-spacing:8px;color:#b42318;font-family:'Courier New',Courier,monospace;">{{ $otp }}</span>
                </div>

                <p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#555555;">
                    This code expires in <strong>{{ $expiresMinutes }} minutes</strong>. Your email will not change until this code is entered. Never share this code with anyone.
                </p>
                <p style="margin:0;font-size:12px;line-height:1.6;color:#777777;">
                    If you did not request this email change, ignore this message and change your account password immediately.
                </p>
            </td>
        </tr>
        <tr>
            <td style="background:#171717;color:#cccccc;padding:14px 24px;font-size:12px;text-align:center;">
                &copy; {{ date('Y') }} JQ Food Hub &middot; Villa Patricia Subd., Mankilam, Tagum City
            </td>
        </tr>
    </table>
</body>
</html>
