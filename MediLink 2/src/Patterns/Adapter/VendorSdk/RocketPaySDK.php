<?php

namespace App\Patterns\Adapter\VendorSdk;

/**
 * Stand-in for Rocket (DBBL Mobile Banking). Works in paisa (integer) and
 * uses "state" codes rather than the string statuses the other SDKs use.
 */
class RocketPaySDK
{
    /** @return array{ref_no:string,state:string} */
    public function submitTransaction(string $accountNo, int $amountInPaisa): array
    {
        return [
            'ref_no' => 'RKT' . strtoupper(bin2hex(random_bytes(5))),
            'state' => 'OK',
            'amountInPaisa' => $amountInPaisa,
        ];
    }
}
