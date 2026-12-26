<?php

namespace App\Jobs;

use App\Mail\VerificationCodeMail;
use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Sends the verification code email through the queue.
 */
class SendVerificationCodeJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param User $user The recipient's account, used for the greeting name.
     * @param VerificationCode $verificationCode The code to display in the email.
     * @param string|null $email Explicit delivery address; defaults to the user's current email.
     */
    public function __construct(
        public User $user,
        public VerificationCode $verificationCode,
        public ?string $email = null,
    ) {
    }

    /**
     * Send the verification email.
     */
    public function handle(): void
    {
        Mail::to($this->email ?? $this->user->email)
            ->send(new VerificationCodeMail($this->user, $this->verificationCode));
    }
}
