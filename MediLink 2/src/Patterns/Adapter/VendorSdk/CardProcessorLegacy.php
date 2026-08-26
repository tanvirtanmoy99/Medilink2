<?php

namespace App\Patterns\Adapter\VendorSdk;

/**
 * Stand-in for a legacy card processor (e.g. an old SSLCOMMERZ-style SDK).
 * Works in integer cents/poisha and returns a boolean flag rather than a
 * status string.
 */
class CardProcessorLegacy
{
    /** @return array{approved:bool,auth_code:string} */
    public function doCharge(int $amountInPoisha, string $cardToken): array
    {
        return [
            'approved' => true,
            'auth_code' => 'CRD' . strtoupper(bin2hex(random_bytes(5))),
            'amountInPoisha' => $amountInPoisha,
        ];
    }
}
