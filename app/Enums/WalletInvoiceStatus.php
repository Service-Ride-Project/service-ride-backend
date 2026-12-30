<?php

namespace App\Enums;

/**
 * Generation state of a wallet invoice PDF. Stored as an integer in the database.
 */
enum WalletInvoiceStatus: int
{
    /**
     * Queued; the worker has not finished the PDF yet.
     */
    case Pending = 1;

    /**
     * The PDF is stored and can be downloaded.
     */
    case Ready = 2;

    /**
     * Generation failed. A new request queues it again.
     */
    case Failed = 3;
}
