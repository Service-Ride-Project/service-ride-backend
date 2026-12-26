<?php

namespace App\Mail;

use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Verification code (OTP) email.
 *
 * Texts come from lang/{locale}/email.php, grouped by the code's `for`
 * purpose (App\Enums\VerificationCodeForEnum). Locale is the one active
 * when the mailable is rendered.
 */
class VerificationCodeMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param User $user The recipient whose name is shown in the email body.
     * @param VerificationCode $verificationCode The code to display; its `for`
     *        attribute selects the wording and its `expires_at` drives the TTL text.
     */
    public function __construct(
        public User $user,
        public VerificationCode $verificationCode,
    ) {
    }

    /**
     * Email envelope; subject is translated per verification purpose.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('email.' . $this->verificationCode->for . '.subject'),
        );
    }

    /**
     * Email content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.verification-code',
        );
    }

    /**
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
