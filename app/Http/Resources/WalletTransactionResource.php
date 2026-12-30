<?php

namespace App\Http\Resources;

use App\Enums\WalletTransactionStatus;
use App\Enums\WalletTransactionType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class WalletTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'wallet_id' => $this->wallet_id,
            'type' => Str::snake($this->type->name),
            'status' => Str::snake($this->status->name),
            'amount' => $this->amount,
            'fee' => $this->fee,
            'total' => $this->amount + $this->fee,
            'description' => $this->description,
            'payment_method' => $this->snapshot_payment_method,
            'payment_instructions' => $this->type === WalletTransactionType::Topup
                && $this->status === WalletTransactionStatus::Pending
                    ? ($this->snapshot_payment_method['instructions'] ?? null)
                    : null,
            'user_withdrawal_id' => $this->user_withdrawal_id,
            'due_at' => $this->due_at,
            'overdue' => $this->due_at !== null
                && $this->status === WalletTransactionStatus::Pending
                && $this->due_at->isPast(),
            'has_proof' => $this->proof_file !== null,
            'can_cancel' => $this->isCancellable(),
            'proof_status' => $this->proof_status ? Str::snake($this->proof_status->name) : null,
            'proof_message' => $this->proof_message,
            'wallet' => $this->whenLoaded('wallet', fn () => new WalletResource($this->wallet)),
            'snapshots' => $this->whenLoaded('snapshots', fn () => $this->snapshots->map(fn ($snapshot) => [
                'status' => Str::snake($snapshot->status->name),
                'note' => $snapshot->note,
                'created_at' => $snapshot->created_at,
            ])),
            'created_at' => $this->created_at,
        ];
    }
}
