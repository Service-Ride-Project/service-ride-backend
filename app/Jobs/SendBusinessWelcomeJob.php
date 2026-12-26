<?php

namespace App\Jobs;

use App\Mail\BusinessWelcomeMail;
use App\Models\Businesses;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Sends the business registration success email through the queue.
 *
 * Informs the owner that their business is registered, gives the frontend
 * access URL ({FRONTEND_URL}/business/{slug}/login) and lists the permit
 * documents that still must be uploaded for verification.
 */
class SendBusinessWelcomeJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param Businesses $business The freshly registered business; its name
     *        personalizes the email and its slug builds the access URL.
     * @param User $user The business owner; recipient of the email and the
     *        account addressed by the login link.
     */
    public function __construct(
        public Businesses $business,
        public User $user,
    ) {
    }

    /**
     * Mail the welcome message to the owner's address.
     *
     * @return void Delivery is fire-and-forget; failures follow the queue
     *         retry policy and nothing is returned.
     * @throws \Symfony\Component\Mailer\Exception\TransportExceptionInterface
     *         When the configured mailer cannot deliver (e.g. SMTP server
     *         unreachable); the job then fails and retries per its policy.
     */
    public function handle(): void
    {
        Mail::to($this->user->email)
            ->send(new BusinessWelcomeMail($this->business, $this->user));
    }
}
