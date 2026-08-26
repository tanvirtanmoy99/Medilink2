<?php

namespace App\Patterns\Adapter;

use App\Patterns\Adapter\VendorSdk\BkashGatewaySDK;

class BkashAdapter implements PaymentGatewayInterface
{
    public function __construct(private readonly BkashGatewaySDK $sdk = new BkashGatewaySDK())
    {
    }

    public function charge(PaymentRequest $request): PaymentResponse
    {
        $result = $this->sdk->sendPayment(
            $request->payerReference,
            $request->amountBdt,
            $request->invoiceId
        );

        return new PaymentResponse(
            success: $result['result'] === 'SUCCESSFUL',
            transactionRef: $result['transactionId'],
            message: 'bKash payment ' . strtolower($result['result']),
        );
    }
}
