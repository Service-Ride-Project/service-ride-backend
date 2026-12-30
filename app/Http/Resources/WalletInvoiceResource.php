<?php

namespace App\Http\Resources;

use App\Models\WalletInvoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletInvoiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var WalletInvoice $invoice */
        $invoice = $this->resource;

        return [
            'id' => $invoice->uuid,
            'status' => strtolower($invoice->status->name),
        ];
    }
}
