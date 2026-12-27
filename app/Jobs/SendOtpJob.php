<?php

namespace App\Jobs;

use App\Enums\OtpPurposeEnum;
use App\Mail\OtpMail;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Issues a one-time code and emails it to the account.
 *
 * The code is generated inside handle() and mailed synchronously, so the
 * plain-text code never sits in the queue payload.
 */
class SendOtpJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param User $user Recipient; its current email address receives the code.
     * @param OtpPurposeEnum $purpose Selects the email wording and the code's purpose.
     */
    public function __construct(
        public User $user,
        public OtpPurposeEnum $purpose,
    ) {
    }

    /**
     * Persist a new code for the user, then mail it.
     *
     * @param OtpService $otp Issues the code and stores its hash.
     * @return void Nothing is returned; the email is sent before the job completes.
     * @throws \Illuminate\Database\QueryException When the code row cannot be stored;
     *         no email is sent and the job follows its retry policy.
     */
    public function handle(OtpService $otp): void
    {
        $code = $otp->issue($this->user, $this->purpose);

        Mail::to($this->user->email)->send(new OtpMail($this->user, $this->purpose, $code));
    }
}
