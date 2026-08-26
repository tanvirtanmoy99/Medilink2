<?php

namespace App\Patterns\Adapter\VendorSdk;

/**
 * Stand-in for the Nagad payment gateway client. Note it takes a single
 * associative array and returns a stdClass, both shaped differently from
 * BkashGatewaySDK — deliberately, to demonstrate the Adapter pattern.
 */
class NagadGatewayClient
{
    public function charge(array $payload): object
    {
        return (object) [
            'status' => 'Success',
            'paymentRefId' => 'NGD' . strtoupper(bin2hex(random_bytes(5))),
            'amount' => $payload['amount'] ?? 0,
        ];
    }
}
