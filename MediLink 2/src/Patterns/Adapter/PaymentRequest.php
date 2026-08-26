<?php

namespace App\Patterns\Adapter;

/** Simple DTO passed to every adapter, regardless of the underlying vendor SDK's shape. */
final class PaymentRequest
{
    public function __construct(
        public readonly float $amountBdt,
        public readonly string $payerReference, // phone number for MFS, card token for cards
        public readonly string $invoiceId,
    ) {
    }
}
