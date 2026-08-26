<?php

namespace App\Patterns\Strategy;

use App\Patterns\Adapter\NagadAdapter;
use App\Patterns\Adapter\PaymentGatewayInterface;
use App\Patterns\Adapter\PaymentRequest;
use App\Patterns\Adapter\PaymentResponse;
use InvalidArgumentException;

class NagadPaymentStrategy implements PaymentStrategyInterface
{
    private PaymentGatewayInterface $gateway;

    public function __construct(?PaymentGatewayInterface $gateway = null)
    {
        $this->gateway = $gateway ?? new NagadAdapter();
    }

    public function methodName(): string
    {
        return 'nagad';
    }

    public function pay(float $amountBdt, string $payerReference, string $invoiceId): PaymentResponse
    {
        if (!preg_match('/^01[3-9]\d{8}$/', $payerReference)) {
            throw new InvalidArgumentException('Nagad number must be a valid BD mobile number (e.g. 01XXXXXXXXX).');
        }

        return $this->gateway->charge(new PaymentRequest($amountBdt, $payerReference, $invoiceId));
    }
}
