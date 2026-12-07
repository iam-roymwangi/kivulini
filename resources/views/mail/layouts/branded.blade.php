<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light only">
    <title>@yield('title', 'Kivulini Adventures')</title>
</head>
<body style="margin:0; padding:0; background-color:#efe6d6; font-family:'Segoe UI', Helvetica, Arial, sans-serif; color:#13261f; -webkit-font-smoothing:antialiased;">
    {{-- Inbox preview text --}}
    <div style="display:none; max-height:0; overflow:hidden; opacity:0;">@yield('preheader')</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#efe6d6;">
        <tr>
            <td align="center" style="padding:32px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px; background-color:#fbf7ef; border-radius:18px; overflow:hidden;">
                    {{-- Header band --}}
                    <tr>
                        <td style="background-color:#0f2e25; padding:22px 28px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="52" valign="middle">
                                        <img src="{{ \App\Support\Seo::LOGO }}" width="42" height="42" alt="Kivulini Adventures" style="display:block; border:0;">
                                    </td>
                                    <td valign="middle" style="padding-left:10px;">
                                        <div style="font-size:13px; font-weight:bold; letter-spacing:3px; text-transform:uppercase; color:#f3ead8;">Kivulini Adventures</div>
                                        <div style="font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#9fb8a9; margin-top:3px;">No tourist traps. Real adventures.</div>
                                    </td>
                                    <td valign="middle" align="right">
                                        @hasSection('badge')
                                            <span style="display:inline-block; border:1px solid #f5a524; border-radius:30px; padding:5px 12px; color:#f5a524; font-size:10px; font-weight:bold; letter-spacing:2px; text-transform:uppercase;">@yield('badge')</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    {{-- Signature stripe --}}
                    <tr>
                        <td style="font-size:0; line-height:0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="55%" height="5" style="background-color:#f5a524;"></td>
                                    <td width="25%" height="5" style="background-color:#c98a1b;"></td>
                                    <td width="20%" height="5" style="background-color:#3f6b57;"></td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    {{-- Body --}}
                    <tr>
                        <td style="padding:30px 28px 10px;">
                            @yield('content')
                        </td>
                    </tr>
                    {{-- Footer --}}
                    <tr>
                        <td style="background-color:#0f2e25; padding:20px 28px; color:#b9cbbf; font-size:12px; line-height:1.7;">
                            <strong style="color:#f5a524;">Kivulini Adventures</strong> &middot; Nairobi, Kenya<br>
                            <a href="mailto:info@kivuliniadventures.com" style="color:#f3ead8; text-decoration:none;">info@kivuliniadventures.com</a>
                            &middot; <a href="tel:+254725038004" style="color:#f3ead8; text-decoration:none;">+254 725 038 004</a><br>
                            <a href="https://kivuliniadventures.com" style="color:#9fb8a9;">kivuliniadventures.com</a>
                            &middot; <a href="https://www.instagram.com/_kivulini.adventures/" style="color:#9fb8a9;">Instagram</a>
                            &middot; <a href="https://www.tiktok.com/@kivuliniadventures" style="color:#9fb8a9;">TikTok</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
