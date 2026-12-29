<?php

namespace App\Jobs;

use App\Mail\VerifyEmailMail;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class SendVerifyEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(public User $user) {}

    /**
     * Build a signed verification link and send the verification email.
     */
    public function handle(): void
    {
        $expiresInMinutes = 60;

        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes($expiresInMinutes),
            ['id' => $this->user->getKey(), 'hash' => sha1($this->user->getEmailForVerification())],
        );

        Mail::to($this->user->email)->send(new VerifyEmailMail(
            $this->user->name,
            $verifyUrl,
            $expiresInMinutes,
        ));
    }
}
