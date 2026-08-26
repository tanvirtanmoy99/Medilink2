<?php

namespace App\Patterns\Strategy;

use App\Patterns\Adapter\PaymentResponse;
use InvalidArgumentException;

/**
 * STRATEGY PATTERN (context)
 *
 * Resolves the method name chosen on the payment form ("card", "bkash",
 * "nagad", "rocket") to the matching strategy and delegates to it. Callers
 * never instantiate a concrete strategy directly.
 */
class PaymentContext
{
    /** @var array<string,PaymentStrategyInterface> */
    private array $strategies;

    public function __construct()
    {
        $this->strategies = [
            'card' => new CardPaymentStrategy(),
            'bkash' => new BkashPaymentStrategy(),
            'nagad' => new NagadPaymentStrategy(),
            'rocket' => new RocketPaymentStrategy(),
        ];
    }

    public function charge(string $method, float $amountBdt, string $payerReference, string $invoiceId): PaymentResponse
    {
        if (!isset($this->strategies[$method])) {
            throw new InvalidArgumentException("Unsupported payment method: {$method}");
        }

        return $this->strategies[$method]->pay($amountBdt, $payerReference, $invoiceId);
    }
}
