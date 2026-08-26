<?php

namespace App\Patterns\Adapter;

/**
 * ADAPTER PATTERN (target interface)
 *
 * Every payment strategy (see Patterns/Strategy) talks to gateways only
 * through this interface, never to a vendor SDK directly. That keeps the
 * inconsistent, vendor-specific method signatures in VendorSdk/ from
 * leaking into the rest of the codebase.
 */
interface PaymentGatewayInterface
{
    public function charge(PaymentRequest $request): PaymentResponse;
}
