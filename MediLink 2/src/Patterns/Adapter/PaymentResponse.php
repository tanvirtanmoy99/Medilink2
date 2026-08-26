<?php

namespace App\Patterns\Adapter;

/** Simple DTO returned by every adapter, regardless of the underlying vendor SDK's shape. */
final class PaymentResponse
{
    public function __construct(
        public readonly bool $success,
        public readonly string $transactionRef,
        public readonly string $message,
    ) {
    }
}
