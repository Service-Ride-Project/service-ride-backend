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
 * Verification email carrying a single-use magic link.
 *
 * Texts come from lang/{locale}/email.php, grouped by the record's `for`
 * purpose (App\Enums\VerificationCodeForEnum). Locale is the one active
 * when the mailable is rendered. The link target is the frontend app URL
 * (config services.frontend.url) plus a per-purpose path and the record's
 * uuid, which acts as the token.
 */
class VerificationCodeMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param User $user The recipient whose name is shown in the email body.
     * @param VerificationCode $verificationCode The record whose `for`
     *        attribute selects the wording and link path, whose `expires_at`
     *        drives the TTL text, and whose `uuid` is the magic-link token.
     */
    public function __construct(
        public User $user,
        public VerificationCode $verificationCode,
    ) {
    }

    /**
     * Email envelope; subject is translated per verification purpose.
     *
     * @return Envelope Subject-only envelope; no CC/BCC or tags.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('email.' . $this->verificationCode->for . '.subject'),
        );
    }

    /**
     * @return Content The verification-code view, given the prebuilt
     *         magic-link URL so the template never assembles paths itself.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.verification-code',
            with: ['verificationUrl' => $this->verificationUrl()],
        );
    }

    /**
     * Build the frontend magic-link URL for the record's purpose.
     *
     * @return string Absolute URL: {services.frontend.url}/{purpose-path}/{uuid},
     *         e.g. http://localhost:5173/reset-password/{uuid} for a
     *         forgot_password record; trailing slashes on the base URL are trimmed.
     * @throws \UnhandledMatchException When the record's `for` value is not
     *         one of the three VerificationCodeForEnum values.
     */
    private function verificationUrl(): string
    {
        $path = match ($this->verificationCode->for) {
            'verify_email' => 'verify-email',
            'forgot_password' => 'reset-password',
            'change_email' => 'confirm-email',
        };

        return rtrim((string) config('services.frontend.url'), '/') . '/' . $path . '/' . $this->verificationCode->uuid;
    }

    /**
     * @return array<int, \Illuminate\Mail\Mailables\Attachment> Always empty; the mail embeds no files.
     */
    public function attachments(): array
    {
        return [];
    }
}
