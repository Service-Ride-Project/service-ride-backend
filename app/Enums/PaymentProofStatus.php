<?php

namespace App\Enums;

/**
 * Review status of the proof of payment uploaded for a top up. Stored as an integer in the database.
 */
enum PaymentProofStatus: int
{
    /**
     * Uploaded and waiting for review.
     */
    case Pending = 1;

    /**
     * Reviewed and accepted, so the top up is credited.
     */
    case Approved = 2;

    /**
     * Reviewed and refused.
     */
    case Rejected = 3;
}
