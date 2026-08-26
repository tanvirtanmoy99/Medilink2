<?php

namespace App\Patterns\Adapter;

use App\Patterns\Adapter\VendorSdk\NagadGatewayClient;

class NagadAdapter implements PaymentGatewayInterface
{
    public function __construct(private readonly NagadGatewayClient $client = new NagadGatewayClient())
    {
    }

    public function charge(PaymentRequest $request): PaymentResponse
    {
        $result = $this->client->charge([
            'amount' => $request->amountBdt,
            'invoice' => $request->invoiceId,
            'msisdn' => $request->payerReference,
        ]);

        return new PaymentResponse(
            success: $result->status === 'Success',
            transactionRef: $result->paymentRefId,
            message: 'Nagad payment ' . strtolower($result->status),
        );
    }
}
