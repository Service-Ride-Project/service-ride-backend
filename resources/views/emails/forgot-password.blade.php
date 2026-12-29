<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Atur ulang kata sandi</title>
</head>
<div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f5f5f7">
    <tr>
        <td align="center" style="padding:24px 12px;">
            <table role="presentation" width="560" cellpadding="0" cellspacing="0" border="0" bgcolor="#ffffff">
                <tr>
                    <td bgcolor="#ffffff" align="left" style="padding:20px 28px;">
                        <img src="{{ asset('images/email/logo-horizontal.png') }}" alt="Service Ride" width="180" border="0">
                    </td>
                </tr>
                <tr>
                    <td height="3" bgcolor="#AF1422" style="font-size:0;line-height:0;">&nbsp;</td>
                </tr>
                <tr>
                    <td style="padding:28px;font-family:Arial,Helvetica,sans-serif;color:#16131f;">
                        <h1 style="font-size:22px;font-weight:bold;line-height:130%;mso-line-height-rule:exactly;color:#16131f;padding:0 0 16px 0;">Atur ulang kata sandi</h1>
                        <p style="font-size:15px;line-height:150%;mso-line-height-rule:exactly;color:#16131f;padding:0 0 12px 0;">Halo {{ $recipientName }},</p>
                        <p style="font-size:15px;line-height:150%;mso-line-height-rule:exactly;color:#16131f;padding:0 0 24px 0;">
                            Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda.
                            Klik tombol di bawah ini untuk membuat kata sandi baru.
                        </p>
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td bgcolor="#AF1422" align="center" style="padding:12px 24px;">
                                    <a href="{{ $resetUrl }}" style="font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:bold;color:#ffffff;text-decoration:none;">Atur ulang kata sandi</a>
                                </td>
                            </tr>
                        </table>
                        <p style="font-size:13px;line-height:150%;mso-line-height-rule:exactly;color:#6b6878;padding:24px 0 8px 0;">
                            Tautan ini berlaku {{ $expiresInMinutes }} menit. Jika tombol tidak berfungsi, salin tautan berikut ke browser:
                        </p>
                        <p style="font-size:13px;line-height:150%;mso-line-height-rule:exactly;color:#AF1422;padding:0 0 24px 0;">
                            <a href="{{ $resetUrl }}" style="color:#AF1422">{{ $resetUrl }}</a>
                        </p>
                        <p style="font-size:13px;line-height:150%;mso-line-height-rule:exactly;color:#6b6878;padding:0;">
                            Jika Anda tidak meminta pengaturan ulang ini, abaikan email ini. Kata sandi Anda tidak akan berubah.
                        </p>
                    </td>
                </tr>
                <tr>
                    <td bgcolor="#f5f5f7" style="padding:16px 28px;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:150%;mso-line-height-rule:exactly;color:#6b6878;">
                        Email ini dikirim otomatis oleh Service Ride. Mohon jangan membalas email ini.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</div>
</html>
