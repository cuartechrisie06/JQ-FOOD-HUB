<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>@yield('title', 'JQ Food Hub')</title>
</head>
<body style="margin:0;padding:24px;background:#fffdf5;font-family:Arial,Helvetica,sans-serif;color:#171717;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #edece6;border-radius:12px;overflow:hidden;">
        <tr>
            <td style="background:#f7c948;padding:20px 24px;border-bottom:3px solid #171717;">
                <strong style="font-size:20px;color:#171717;">JQ Food Hub</strong>
                <div style="font-size:12px;color:#2b2b2b;margin-top:2px;">Authentic Lumpia &amp; Catering &middot; Mankilam, Tagum City</div>
            </td>
        </tr>
        <tr>
            <td style="padding:28px 24px;font-size:14px;line-height:1.6;color:#333333;">
                @yield('content')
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
