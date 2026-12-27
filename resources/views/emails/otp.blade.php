<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml"
>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ __('email.otp.' . $purposeKey . '.subject') }}</title>
</head>
<body
    style="margin:0; padding:0; width:100%; background-color:#f4f5f7; font-family:'Helvetica Neue', Helvetica, Arial, sans-serif; -webkit-font-smoothing:antialiased;">

{{-- Preheader (hidden preview text) --}}
<div style="display:none; max-height:0; overflow:hidden; mso-hide:all;">{{ __('email.otp.' . $purposeKey . '.subject') }}</div>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#f4f5f7;">
    <tr>
        <td align="center" style="padding:40px 16px;">

            {{-- Card --}}
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="600"
                   style="width:600px; max-width:600px; background-color:#ffffff; border:1px solid #e5e7eb; border-radius:8px;">
                <tr>
                    <td align="center" style="padding:48px 48px 40px 48px;">

                        {{-- Logo (image only) --}}
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td align="center" style="padding-bottom:32px;">
                                    <img src="{{ url('logo_square.avif') }}" alt="Service Ride" width="100"
                                         height="100"
                                         style="display:block; width:100px; height:100px; border:0; outline:none; text-decoration:none; -ms-interpolation-mode:bicubic;">
                                </td>
                            </tr>
                        </table>

                        {{-- Heading --}}
                        <h1 style="margin:0 0 16px 0; font-family:'Helvetica Neue', Helvetica, Arial, sans-serif; font-size:22px; font-weight:700; line-height:1.3; color:#1f2329;">{{ __('email.otp.' . $purposeKey . '.heading') }}</h1>

                        {{-- Greeting --}}
                        <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6; color:#1f2329;">{{ __('email.greeting', ['name' => $user->name]) }}</p>

                        {{-- Description --}}
                        <p style="margin:0 0 32px 0; font-size:13px; line-height:1.6; color:#5f6368;">{{ __('email.otp.' . $purposeKey . '.intro') }}</p>

                        {{-- One-time code --}}
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                            <tr>
                                <td align="center">
                                    <p style="margin:0 0 8px 0; font-size:12px; line-height:1.6; color:#5f6368;">{{ __('email.otp.code_label') }}</p>
                                    <p style="margin:0; display:inline-block; background-color:#f4f5f7; border:1px solid #e5e7eb; border-radius:6px; padding:14px 28px; font-family:'Courier New', Courier, monospace; font-size:28px; font-weight:700; letter-spacing:6px; color:#1f2329;">{{ $code }}</p>
                                </td>
                            </tr>
                        </table>

                        {{-- Disclaimer --}}
                        <p style="margin:32px 0 0 0; font-size:12px; line-height:1.7; color:#8a919b;">{{ __('email.otp.disclaimer', ['minutes' => $ttlMinutes]) }}</p>

                    </td>
                </tr>

                {{-- Footer --}}
                <tr>
                    <td align="center" style="padding:0 48px 40px 48px;">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                            <tr>
                                <td style="border-top:1px solid #e5e7eb; padding-top:24px;">
                                    <p style="margin:0 0 12px 0; font-size:12px; line-height:1.6; color:#8a919b;">{{ __('email.tagline') }}</p>
                                    <p style="margin:0; font-size:11px; line-height:1.6; color:#a8adb5;">{{ __('email.copyright', ['year' => date('Y')]) }}</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

        </td>
    </tr>
</table>

</body>
</html>
