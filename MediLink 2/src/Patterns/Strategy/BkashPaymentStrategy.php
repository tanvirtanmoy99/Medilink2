<?php

namespace App\Patterns\Strategy;

use App\Patterns\Adapter\BkashAdapter;
use App\Patterns\Adapter\PaymentGatewayInterface;
use App\Patterns\Adapter\PaymentRequest;
use App\Patterns\Adapter\PaymentResponse;
use InvalidArgumentException;

class BkashPaymentStrategy implements PaymentStrategyInterface
{
    private PaymentGatewayInterface $gateway;

    public function __construct(?PaymentGatewayInterface $gateway = null)
    {
        $this->gateway = $gateway ?? new BkashAdapter();
    }

    public function methodName(): string
    {
        return 'bkash';
    }

    public function pay(float $amountBdt, string $payerReference, string $invoiceId): PaymentResponse
    {
        if (!preg_match('/^01[3-9]\d{8}$/', $payerReference)) {
            throw new InvalidArgumentException('bKash number must be a valid BD mobile number (e.g. 01XXXXXXXXX).');
        }

        return $this->gateway->charge(new PaymentRequest($amountBdt, $payerReference, $invoiceId));
    }
}
