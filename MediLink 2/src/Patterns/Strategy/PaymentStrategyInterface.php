<?php

namespace App\Patterns\Strategy;

use App\Patterns\Adapter\PaymentResponse;

/**
 * STRATEGY PATTERN
 *
 * "How do we charge the patient" varies by chosen method (card / bKash /
 * Nagad / Rocket) but the booking flow (see Patterns/Facade/BookingFacade)
 * shouldn't need an if/switch over every method. Each concrete strategy
 * below picks its own adapter (see Patterns/Adapter) and validates its own
 * payer-reference format; PaymentContext just calls pay().
 */
interface PaymentStrategyInterface
{
    public function methodName(): string;

    public function pay(float $amountBdt, string $payerReference, string $invoiceId): PaymentResponse;
}
