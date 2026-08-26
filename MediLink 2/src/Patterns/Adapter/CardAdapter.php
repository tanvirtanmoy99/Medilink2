<?php

namespace App\Patterns\Adapter;

use App\Patterns\Adapter\VendorSdk\CardProcessorLegacy;

class CardAdapter implements PaymentGatewayInterface
{
    public function __construct(private readonly CardProcessorLegacy $processor = new CardProcessorLegacy())
    {
    }

    public function charge(PaymentRequest $request): PaymentResponse
    {
        $amountInPoisha = (int) round($request->amountBdt * 100);
        $result = $this->processor->doCharge($amountInPoisha, $request->payerReference);

        return new PaymentResponse(
            success: $result['approved'],
            transactionRef: $result['auth_code'],
            message: $result['approved'] ? 'Card payment approved' : 'Card payment declined',
        );
    }
}
