<?php

namespace App\Patterns\Adapter\VendorSdk;

/**
 * Stand-in for the real bKash Merchant API SDK. Real integrations call out
 * over HTTPS with OAuth tokens; this simulates success/failure so the rest
 * of the app can be built and demoed without live merchant credentials.
 * Its method signature intentionally does NOT match the other three
 * "vendor" SDKs below — that mismatch is exactly what the Adapter pattern
 * (see ../BkashAdapter.php) exists to hide from the rest of the app.
 */
class BkashGatewaySDK
{
    /** @return array{transactionId:string,result:string} */
    public function sendPayment(string $msisdn, float $amount, string $invoiceRef): array
    {
        return [
            'transactionId' => 'BKS' . strtoupper(bin2hex(random_bytes(5))),
            'result' => 'SUCCESSFUL',
            'amount' => $amount,
            'invoiceRef' => $invoiceRef,
        ];
    }
}
