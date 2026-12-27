<?php

namespace App\Mail;

use App\Enums\OtpPurposeEnum;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Email carrying a six-digit one-time code.
 *
 * Sent synchronously from SendOtpJob, so it does not implement ShouldQueue
 * and the code is never serialized into a queue payload. Wording comes from
 * lang/{locale}/email.php under otp.{purpose}.
 */
class OtpMail extends Mailable
{
    /**
     * @param User $user Recipient; the name is shown in the greeting.
     * @param OtpPurposeEnum $purpose Selects subject and heading wording.
     * @param string $code Six-digit code in plain text, shown once in the email.
     */
    public function __construct(
        public User $user,
        public OtpPurposeEnum $purpose,
        public string $code,
    ) {
    }

    /**
     * @return Envelope Subject-only envelope for the purpose.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('email.otp.' . $this->purpose->wire() . '.subject'),
        );
    }

    /**
     * @return Content The OTP view with the code, its purpose and the validity window.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.otp',
            with: [
                'code' => $this->code,
                'purposeKey' => $this->purpose->wire(),
                'ttlMinutes' => OtpService::CODE_TTL_MINUTES,
            ],
        );
    }
}
