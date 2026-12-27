<?php

namespace App\Services;

use App\Enums\UploadKindEnum;
use App\Models\Order;
use App\Models\OrderShop;
use App\Models\UploadList;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

/**
 * Renders invoice PDFs and files them in the invoices disk.
 *
 * Two documents exist: the order invoice covers every shop slice of an order
 * and is meant for the buyer and the platform; the shop invoice covers one
 * slice and is meant for that business's staff.
 */
class OrderInvoiceService
{
    public function __construct(
        private UploadService $uploads,
    ) {
    }

    /**
     * Produce the order invoice, or return the one already filed.
     *
     * @param Order $order Order to invoice; its shops and items are loaded here.
     * @return UploadList The register row for the PDF in the invoices disk.
     * @throws \Throwable When the PDF cannot be rendered or stored; nothing is
     *         registered in that case.
     */
    public function generate(Order $order): UploadList
    {
        $existing = $this->uploads->findFor(UploadKindEnum::OrderInvoice, $order);

        if ($existing !== null) {
            return $existing;
        }

        $order->loadMissing(['shops.items', 'shops.courier']);

        $bytes = Pdf::loadView('pdf.order-invoice', [
            'order' => $order,
            'shops' => $order->shops,
            'totals' => [
                'subtotal' => (float) $order->subtotal,
                'shipping' => (float) $order->shipping_total,
                'discounts' => (float) $order->discount_total,
                'total' => (float) $order->grand_total,
            ],
        ])->output();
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

    /**
     * Produce the invoice of one shop slice, or return the one already filed.
     *
     * @param OrderShop $shop Slice to invoice; its order, items and courier are loaded here.
     * @return UploadList The register row for the PDF in the invoices disk.
     * @throws \Throwable When the PDF cannot be rendered or stored; nothing is
     *         registered in that case.
     */
    public function generateForShop(OrderShop $shop): UploadList
    {
        $existing = $this->uploads->findFor(UploadKindEnum::ShopInvoice, $shop);

        if ($existing !== null) {
            return $existing;
        }

        $shop->loadMissing(['items', 'courier', 'order']);
        $order = $shop->order;

        $bytes = Pdf::loadView('pdf.order-invoice', [
            'order' => $order,
            'shops' => collect([$shop]),
            'totals' => $this->shopTotals($shop),
        ])->output();
        $name = 'invoice-'.$order->number.'-shop-'.$shop->id.'.pdf';

        return $this->uploads->store(
            UploadKindEnum::ShopInvoice,
            'invoices',
            $name,
            $bytes,
            'application/pdf',
            $name,
            null,
            $shop,
        );
    }

    /**
     * Summary figures of one slice: goods, its shipping, its discounts and the total.
     *
     * @param OrderShop $shop Slice with items loaded.
     * @return array{subtotal: float, shipping: float, discounts: float, total: float}
     *         Amounts in rupiah; discounts are the ones applied to this slice only.
     */
    private function shopTotals(OrderShop $shop): array
    {
        $subtotal = (float) $shop->items->sum(fn ($item): float => (float) $item->subtotal);
        $discounts = (float) collect($shop->shipping_breakdown['discounts'] ?? [])
            ->sum(fn (array $row): float => (float) ($row['amount'] ?? 0));
        $shipping = (float) $shop->shipping_cost;

        return [
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'discounts' => $discounts,
            'total' => round($subtotal + $shipping - $discounts, 2),
        ];
    }
}
