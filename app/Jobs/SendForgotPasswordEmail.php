<?php

namespace App\Jobs;

use App\Mail\ForgotPasswordMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendForgotPasswordEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $email,
        public string $name,
        public string $token,
    ) {}

    /**
     * Build the reset link and send the forgot password email.
     */
    public function handle(): void
    {
        $resetUrl = config('services.frontend.url').'/atur-ulang-password?'.http_build_query([
            'token' => $this->token,
            'email' => $this->email,
        ]);

        Mail::to($this->email)->send(new ForgotPasswordMail(
            $this->name,
            $resetUrl,
            (int) config('auth.passwords.users.expire'),
        ));
    }
}
