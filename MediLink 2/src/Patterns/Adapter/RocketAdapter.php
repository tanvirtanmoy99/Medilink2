<?php

namespace App\Patterns\Adapter;

use App\Patterns\Adapter\VendorSdk\RocketPaySDK;

class RocketAdapter implements PaymentGatewayInterface
{
    public function __construct(private readonly RocketPaySDK $sdk = new RocketPaySDK())
    {
    }

    public function charge(PaymentRequest $request): PaymentResponse
    {
        $amountInPaisa = (int) round($request->amountBdt * 100);
        $result = $this->sdk->submitTransaction($request->payerReference, $amountInPaisa);

        return new PaymentResponse(
            success: $result['state'] === 'OK',
            transactionRef: $result['ref_no'],
            message: 'Rocket payment state: ' . $result['state'],
        );
    }
}
