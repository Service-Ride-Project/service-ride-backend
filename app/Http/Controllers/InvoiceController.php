<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesCatalogRequests;
use App\Models\Order;
use App\Models\UploadList;
use App\Services\OrderInvoiceService;
use App\Services\OrderService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

/**
 * Printable PDF invoices for buyers, business staff and platform staff.
 *
 * Invoices are issued at checkout. An order without a filed invoice (for
 * example one created before invoices existed) gets one on first request.
 */
class InvoiceController extends Controller
{
    use HandlesCatalogRequests;

    /**
     * Download the order invoice as a PDF for the buyer who placed the order.
     *
     * @param Request $request Authenticated shopper.
     * @param OrderService $orders Finds orders owned by the caller.
     * @param OrderInvoiceService $invoices Returns or renders the order invoice.
     * @param int $order Order id from the path.
     * @return SymfonyResponse PDF file (application/pdf, inline) or a JSON error.
     */
    #[OpenApiResponse(200, 'The order invoice as a PDF document, listing every shop in the order, the totals and the payment date.')]
    #[OpenApiResponse(404, 'No order with that id exists on this account.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'The invoice could not be produced; try again later.', type: 'array{message: string}')]
    public function order(Request $request, OrderService $orders, OrderInvoiceService $invoices, int $order): SymfonyResponse
    {
        $found = $orders->findOwned($request->user(), $order);

        if ($found === null) {
            return $this->errorResponse('marketplace.order.not_found', Response::HTTP_NOT_FOUND);
        }

        return $this->orderPdf($found, $invoices);
    }

    /**
     * Download the invoice of one shop slice as a PDF for that business's staff.
     *
     * @param Request $request Business owner, warehouse staff or platform staff, already checked by business.staff.
     * @param OrderService $orders Finds the slice within the routed business.
     * @param OrderInvoiceService $invoices Returns or renders the shop invoice.
     * @param string $slug Business slug from the path.
     * @param int $shop Order slice id from the path.
     * @return SymfonyResponse PDF file (application/pdf, inline) or a JSON error.
     */
    #[OpenApiResponse(200, 'The invoice of this business\'s part of the order as a PDF document, with the slice totals.')]
    #[OpenApiResponse(404, 'No order slice with that id belongs to this business.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'The invoice could not be produced; try again later.', type: 'array{message: string}')]
    public function shop(Request $request, OrderService $orders, OrderInvoiceService $invoices, string $slug, int $shop): SymfonyResponse
    {
        $found = $orders->findForBusiness($this->business($request), $shop);

        if ($found === null) {
            return $this->errorResponse('marketplace.fulfilment.not_found', Response::HTTP_NOT_FOUND);
        }

        try {
            $entry = $invoices->generateForShop($found);
        } catch (Throwable $e) {
            report($e);

            return $this->errorResponse('marketplace.failed', Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->file($entry);
    }

    /**
     * Download any order invoice as a PDF for platform staff (moderation).
     *
     * @param OrderInvoiceService $invoices Returns or renders the order invoice.
     * @param int $order Order id from the path, of any buyer.
     * @return SymfonyResponse PDF file (application/pdf, inline) or a JSON error.
     */
    #[OpenApiResponse(200, 'The order invoice as a PDF document, for any order on the platform.')]
    #[OpenApiResponse(404, 'No order with that id exists.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'The invoice could not be produced; try again later.', type: 'array{message: string}')]
    public function platform(OrderInvoiceService $invoices, int $order): SymfonyResponse
    {
        $found = Order::query()->find($order);

        if ($found === null) {
            return $this->errorResponse('marketplace.order.not_found', Response::HTTP_NOT_FOUND);
        }

        return $this->orderPdf($found, $invoices);
    }

    /**
     * Stream the order invoice, rendering it first when it is not filed yet.
     *
     * @param Order $order Order whose invoice is requested.
     * @param OrderInvoiceService $invoices Returns or renders the order invoice.
     * @return SymfonyResponse PDF file, or a JSON 500 when rendering or storing fails.
     */
    private function orderPdf(Order $order, OrderInvoiceService $invoices): SymfonyResponse
    {
        try {
            $entry = $invoices->generate($order);
        } catch (Throwable $e) {
            report($e);

            return $this->errorResponse('marketplace.failed', Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->file($entry);
    }

    /**
     * Send a filed invoice PDF inline with its original file name.
     *
     * @param UploadList $entry Register row of an invoice PDF.
     * @return SymfonyResponse The PDF stream with Content-Type application/pdf.
     */
    private function file(UploadList $entry): SymfonyResponse
    {
        return Storage::disk($entry->disk)->response(
            $entry->path,
            $entry->original_name,
            ['Content-Type' => 'application/pdf'],
            'inline',
        );
    }
}
