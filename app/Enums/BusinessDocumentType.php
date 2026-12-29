<?php

namespace App\Enums;

/**
 * Legal documents a business owner must upload before the admin can approve the business.
 */
enum BusinessDocumentType: string
{
    /** Nomor Induk Berusaha. */
    case Nib = 'nib';

    /** Tax identification number of the company. */
    case Npwp = 'npwp';

    /** Identity card of the owner. */
    case OwnerIdCard = 'owner_id_card';
}
