<?php

namespace App\Services;

use App\Services\Payments\PaymentChargeRequest;
use App\Services\Payments\PaymentChargeResult;

/**
 * Integration point for card payment providers (Paymob, Stripe, etc.).
 *
 * Bind a concrete implementation in AppServiceProvider.
 * Replace FakePaymentGateway with the real gateway class when API keys arrive.
 */
interface PaymentGateway
{
    public function charge(PaymentChargeRequest $request): PaymentChargeResult;
}
