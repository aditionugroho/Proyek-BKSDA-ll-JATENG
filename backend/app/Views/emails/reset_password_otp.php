<?php
$safeOtp = htmlspecialchars(
    (string) $otp,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Reset Password E-Office</title>
</head>

<body style="margin:0;padding:0;background-color:#ffffff;font-family:Arial,Helvetica,sans-serif;color:#263b32;">

<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
    Permintaan verifikasi reset password akun E-Office Anda.
</div>

<table role="presentation" width="100%" cellspacing="0"
       cellpadding="0" border="0"
       style="background-color:#ffffff;">
    <tr>
        <td align="center" style="padding:32px 12px;">

            <table role="presentation" width="600"
                   cellspacing="0" cellpadding="0" border="0"
                   style="width:100%;max-width:600px;background-color:#ffffff;">

                <!-- Header -->
                <tr>
                    <td align="center"
                        style="background-color:#ffffff;padding:34px 24px;color:#174b36;">

                        <table role="presentation"
                               cellspacing="0" cellpadding="0"
                               border="0">
                            <tr>
                                <td align="center" style="padding:0;">
                                    <?php if (!empty($logoCid)): ?>
                                    <img src="cid:<?= htmlspecialchars((string) $logoCid, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="Logo Kehutanan" width="88" height="88" style="display:block;width:88px;height:88px;border:0;">
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>

                        <h1 style="margin:18px 0 5px;font-size:29px;letter-spacing:2px;font-weight:bold;">
                            E-OFFICE
                        </h1>

                        <p style="margin:0;color:#557566;font-size:14px;letter-spacing:1px;">
                            BKSDA JAWA TENGAH
                        </p>

                    </td>
                </tr>



                <!-- Main content -->
                <tr>
                    <td style="padding:32px 28px;">

                        <?php if (!empty($securityCid)): ?>
                        <table role="presentation" align="center" cellspacing="0" cellpadding="0" border="0"><tr><td style="padding:0 0 8px;"><img src="cid:<?= htmlspecialchars((string) $securityCid, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="Keamanan akun" width="64" height="64" style="display:block;width:64px;height:64px;border:0;"></td></tr></table>
                        <?php endif; ?>
                        <p style="margin:0 0 10px;color:#668174;font-size:11px;font-weight:bold;letter-spacing:2px;text-align:center;">
                            KEAMANAN AKUN
                        </p>

                        <h2 style="margin:0 0 28px;text-align:center;font-size:24px;line-height:1.4;color:#174b36;">
                            Verifikasi Reset Password
                        </h2>

                        <p style="margin:0 0 14px;font-size:15px;line-height:1.8;">
                            Halo,
                        </p>

                        <p style="margin:0 0 24px;font-size:15px;line-height:1.8;color:#475569;">
                            Kami menerima permintaan untuk mengatur
                            ulang kata sandi akun E-Office Anda.
                            Gunakan kode verifikasi berikut untuk
                            melanjutkan proses tersebut.
                        </p>

                        <!-- OTP box -->
                        <table role="presentation" width="100%"
                               cellspacing="0" cellpadding="0"
                               border="0"
                               style="background-color:#ffffff;border:1px solid #c6ddce;border-radius:12px;">
                            <tr>
                                <td align="center"
                                    style="padding:26px 10px;">

                                    <p style="margin:0 0 18px;font-size:11px;font-weight:bold;color:#557566;letter-spacing:2px;">
                                        KODE VERIFIKASI OTP
                                    </p>

                                    <div style="display:inline-block;background-color:#ffffff;padding:14px 18px;font-family:Consolas,'Courier New',monospace;font-size:32px;font-weight:bold;letter-spacing:6px;line-height:1.3;color:#174b36;">
                                        <?= $safeOtp ?>
                                    </div>

                                    <p style="margin:18px 0 0;font-size:13px;color:#557566;">
                                        Berlaku selama
                                        <strong>5 menit</strong>
                                    </p>

                                </td>
                            </tr>
                        </table>

                        <p style="margin:22px 0;font-size:14px;line-height:1.8;color:#475569;">
                            Masukkan kode tersebut pada halaman
                            verifikasi E-Office yang sedang Anda buka.
                        </p>

                        <!-- Security notice -->
                        <table role="presentation" width="100%"
                               cellspacing="0" cellpadding="0"
                               border="0"
                               style="background-color:#ffffff;border-left:2px solid #c6a65b;">
                            <tr>
                                <td style="padding:17px 18px;">

                                    <p style="margin:0 0 8px;font-size:14px;font-weight:bold;color:#856322;">
                                        Pemberitahuan Keamanan
                                    </p>

                                    <p style="margin:0;font-size:13px;line-height:1.8;color:#856322;">
                                        Jangan bagikan kode OTP ini
                                        kepada siapa pun, termasuk
                                        petugas atau administrator
                                        E-Office.
                                    </p>

                                </td>
                            </tr>
                        </table>

                        <p style="margin:24px 0;font-size:13px;line-height:1.8;color:#64748b;">
                            Jika Anda tidak meminta pengaturan ulang
                            kata sandi, abaikan email ini. Kata sandi
                            Anda tidak akan berubah hanya karena
                            menerima kode verifikasi ini.
                        </p>

                        <hr style="border:0;border-top:1px solid #e2e8f0;margin:24px 0;">

                        <p style="margin:0 0 5px;font-size:14px;color:#64748b;">
                            Salam hormat,
                        </p>

                        <p style="margin:0;font-size:15px;font-weight:bold;color:#174b36;">
                            Tim E-Office
                        </p>

                        <p style="margin:5px 0 0;font-size:13px;color:#64748b;">
                            Balai Konservasi Sumber Daya Alam
                            Jawa Tengah
                        </p>

                    </td>
                </tr>

                <!-- Footer -->
                <tr>
                    <td align="center"
                        style="padding:24px 20px;background-color:#ffffff;border-top:1px solid #e2e8f0;">

                        <p style="margin:0 0 8px;font-size:12px;font-weight:bold;color:#557566;">
                            E-OFFICE BKSDA JAWA TENGAH
                        </p>

                        <p style="margin:0 0 8px;font-size:11px;line-height:1.7;color:#84948b;">
                            Email ini dikirim secara otomatis.
                            Mohon tidak membalas email ini.
                        </p>

                        <p style="margin:0;font-size:11px;color:#84948b;">
                            &copy; <?= date('Y') ?> E-Office BKSDA Jawa Tengah
                        </p>

                    </td>
                </tr>

            </table>

        </td>
    </tr>
</table>

</body>
</html>