<?php

namespace App\Services;

use App\Enums\UploadKindEnum;
use App\Models\Order;
use App\Models\UploadList;
use Barryvdh\DomPDF\Facade\Pdf;
use Throwable;

/**
 * Renders the invoice PDF of a completed order and files it in the invoices disk.
 */
class OrderInvoiceService
{
    public function __construct(
        private UploadService $uploads,
    ) {
    }

    /**
     * Produce the invoice for an order, or return the one already filed.
     *
     * @param Order $order Order to invoice; its shops and items are loaded here.
     * @return UploadList The register row for the PDF in storage/app/invoices.
     * @throws Throwable When rendering or writing the PDF fails; no row is written then.
     */
    public function generate(Order $order): UploadList
    {
        $existing = $this->uploads->findFor(UploadKindEnum::OrderInvoice, $order);

        if ($existing !== null) {
            return $existing;
        }

        $order->loadMissing(['shops.items', 'shops.courier']);

        $bytes = Pdf::loadView('pdf.order-invoice', ['order' => $order])->output();
        $name = 'invoice-'.$order->number.'.pdf';

        return $this->uploads->store(
            UploadKindEnum::OrderInvoice,
            'invoices',
            $name,
            $bytes,
            'application/pdf',
            $name,
            null,
            $order,
        );
    }
}
