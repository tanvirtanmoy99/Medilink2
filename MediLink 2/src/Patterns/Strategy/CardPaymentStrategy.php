<?php

namespace App\Patterns\Strategy;

use App\Patterns\Adapter\CardAdapter;
use App\Patterns\Adapter\PaymentGatewayInterface;
use App\Patterns\Adapter\PaymentRequest;
use App\Patterns\Adapter\PaymentResponse;
use InvalidArgumentException;

class CardPaymentStrategy implements PaymentStrategyInterface
{
    private PaymentGatewayInterface $gateway;

    public function __construct(?PaymentGatewayInterface $gateway = null)
    {
        $this->gateway = $gateway ?? new CardAdapter();
    }

    public function methodName(): string
    {
        return 'card';
    }

    public function pay(float $amountBdt, string $payerReference, string $invoiceId): PaymentResponse
    {
        if (!preg_match('/^\d{12,19}$/', $payerReference)) {
            throw new InvalidArgumentException('Card token/number must be 12-19 digits.');
        }

        return $this->gateway->charge(new PaymentRequest($amountBdt, $payerReference, $invoiceId));
    }
}
