<?php

namespace App\Enums;

/**
 * What an entry in the UploadList table stores. Values are stored as ints in
 * the upload_list.kind column.
 */
enum UploadKindEnum: int
{
    case OrderInvoice = 1;
    case ProductImage = 2;
    case ShopInvoice = 3;
    case ProfilePhoto = 4;

    /**
     * @return string Consumer-facing token, e.g. "order_invoice".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }
}
