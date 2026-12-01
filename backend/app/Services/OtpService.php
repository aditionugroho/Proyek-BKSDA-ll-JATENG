<?php

namespace App\Services;

class OtpService
{
    public function generateOtp(): string
    {
        return (string) random_int(100000, 999999);
    }

    public function sendEmailOtp(
        string $emailAddress,
        string $otp
    ): bool {
        try {
        $sender = env('OTP_EMAIL_FROM') ?: config('Email')->fromEmail;
        if (!filter_var($sender, FILTER_VALIDATE_EMAIL)) {
            log_message('error', 'OTP_SENDER_INVALID');
            return false;
        }
        $email = service('email');
        $email->clear(true);
        $email->setFrom($sender, env('OTP_EMAIL_NAME', 'E-Office BKSDA'));
        $email->setMailType('html');

        $email->setTo($emailAddress);

        $email->setSubject(
            'Kode OTP Reset Password E-Office'
        );

        $logoCid = null;
        $securityCid = null;
        $assetRoot = FCPATH . 'assets/js/images/';
        // Retry with static branding, then without images if needed.
        foreach ([['logo-otp-animated.gif', 'security-otp-animated.gif'], ['logokehutanan.jpeg'], []] as $assets) {
            $email->clear(true);
            $email->setFrom($sender, env('OTP_EMAIL_NAME', 'E-Office BKSDA'));
            $email->setMailType('html');
            $email->setTo($emailAddress);
            $email->setSubject('Kode OTP Reset Password E-Office');
            $logoCid = $securityCid = null;
            try {
                $cids = [];
                foreach ($assets as $asset) {
                    $path = $assetRoot . $asset;
                    if (!is_file($path) || !is_readable($path) || $email->attach($path, 'inline') === false) {
                        throw new \RuntimeException('OTP_BRANDING_UNAVAILABLE');
                    }
                    $cid = $email->setAttachmentCID($path);
                    if (!is_string($cid) || $cid === '') {
                        throw new \RuntimeException('OTP_BRANDING_CID_FAILED');
                    }
                    $cids[] = $cid;
                }
                $logoCid = $cids[0] ?? null;
                $securityCid = $cids[1] ?? null;
                break;
            } catch (\Throwable $brandingError) {
                log_message('warning', 'OTP_BRANDING_FALLBACK');
            }
        }
        $message = view('emails/reset_password_otp', [
            'otp' => $otp,
            'logoCid' => $logoCid,
            'securityCid' => $securityCid,
        ]);

        $email->setMessage($message);

        return $email->send();
        } catch (\Throwable $e) {
            log_message('error', 'OTP_EMAIL_EXCEPTION');
            return false;
        }
    }
}