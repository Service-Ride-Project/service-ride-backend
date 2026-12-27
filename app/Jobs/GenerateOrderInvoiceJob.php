<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\OrderInvoiceService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Renders and files the invoice of an order once it reaches Completed.
 */
class GenerateOrderInvoiceJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param int $orderId Id of the completed order to invoice.
     */
    public function __construct(
        public int $orderId,
    ) {
    }

    /**
     * @param OrderInvoiceService $invoices Renders and files the PDF.
     * @return void
     * @throws \Throwable When the PDF cannot be rendered or stored; the job is retried by the queue.
     */
    public function handle(OrderInvoiceService $invoices): void
    {
        $order = Order::query()->find($this->orderId);

        if ($order !== null) {
            $invoices->generate($order);
        }
    }
}
