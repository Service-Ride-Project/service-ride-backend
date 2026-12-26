<?php

namespace App\Jobs;

use App\Enums\VerificationCodeForEnum;
use App\Mail\VerificationCodeMail;
use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Sends the verification email through the queue.
 *
 * Owns the whole verification-record lifecycle for a dispatch: the
 * VerificationCode row (uuid, purpose, expiry, user link) is assembled and
 * persisted here; the uuid doubles as the single-use magic-link token that
 * the email points the recipient to, so no OTP code is generated anymore.
 */
class SendVerificationCodeJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param User $user The recipient's account; embedded into the created
     *        VerificationCode (user_id) and used for the email greeting.
     * @param VerificationCodeForEnum $for One of the three purposes:
     *        VERIFY_MAIL ('verify_email', signup), FORGOT_PASSWORD
     *        ('forgot_password', reset) or CHANGE_EMAIL ('change_email',
     *        sent to the NEW address via $email, not the current one).
     *        Selects the magic-link path and the expiry window.
     * @param string|null $email Explicit delivery address; defaults to the
     *        user's current email. Only the CHANGE_EMAIL flow should differ.
     * @param string|null $payload Optional value stored with the record.
     *        CHANGE_EMAIL passes the NEW email address so the confirmation
     *        endpoint knows which address to adopt; other purposes leave it
     *        null.
     */
    public function __construct(
        public User $user,
        public VerificationCodeForEnum $for,
        public ?string $email = null,
        public ?string $payload = null,
    ) {
    }

    /**
     * Persist a fresh verification record linked to the user, then mail its
     * magic link. The record is saved BEFORE sending so a recipient who
     * clicks instantly can already verify against it.
     *
     * Link expiry per purpose: 24 hours for verify_email and change_email,
     * 60 minutes for forgot_password.
     *
     * @return void The created model is consumed internally; nothing is returned.
     * @throws \Illuminate\Database\QueryException When the record cannot be
     *         inserted, e.g. the user no longer exists (FK violation) or the
     *         database is unreachable; the job then fails and follows its
     *         retry policy without sending the email.
     */
    public function handle(): void
    {
        $ttlMinutes = match ($this->for) {
            VerificationCodeForEnum::FORGOT_PASSWORD => 60,
            default => 1440,
        };

        $verificationCode = new VerificationCode();
        $verificationCode->user()->associate($this->user);
        $verificationCode->uuid = (string) Str::uuid7();
        $verificationCode->for = $this->for->value;
        $verificationCode->payload = $this->payload;
        $verificationCode->expires_at = now()->addMinutes($ttlMinutes);
        $verificationCode->save();

        Mail::to($this->email ?? $this->user->email)
            ->send(new VerificationCodeMail($this->user, $verificationCode));
    }
}
