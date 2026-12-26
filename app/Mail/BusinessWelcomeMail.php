<?php

namespace App\Mail;

use App\Models\Businesses;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Business registration success email.
 *
 * Texts come from lang/{locale}/email.php under the business_welcome group.
 * Locale is the one active when the mailable is rendered. The access link
 * targets the frontend app URL (config services.frontend.url) with the
 * business slug, and the permit checklist is rendered from
 * App\Enums\BusinessPermitTypeEnum labels.
 */
class BusinessWelcomeMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param Businesses $business The registered business; provides the name
     *        for personalization and the slug for the access URL.
     * @param User $user The business owner; provides the greeting name.
     */
    public function __construct(
        public Businesses $business,
        public User $user,
    ) {
    }

    /**
     * Email envelope; subject is translated.
     *
     * @return Envelope Subject-only envelope; no CC/BCC or tags.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('email.business_welcome.subject'),
        );
    }

    /**
     * @return Content The business-welcome view, given the prebuilt access
     *         URL so the template never assembles paths itself.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.business-welcome',
            with: ['businessAccessUrl' => $this->businessAccessUrl()],
        );
    }

    /**
     * Build the frontend business-login URL for the registered business.
     *
     * @return string Absolute URL {services.frontend.url}/business/{slug}/login,
     *         e.g. http://localhost:5173/business/toko-aby12cd34ef/login;
     *         trailing slashes on the base URL are trimmed.
     */
    private function businessAccessUrl(): string
    {
        return rtrim((string) config('services.frontend.url'), '/') . '/business/' . $this->business->slug . '/login';
    }

    /**
     * @return array<int, \Illuminate\Mail\Mailables\Attachment> Always empty; the mail embeds no files.
     */
    public function attachments(): array
    {
        return [];
    }
}
