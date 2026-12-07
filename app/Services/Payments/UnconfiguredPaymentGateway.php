<?php

namespace App\Services\Payments;

use App\Services\PaymentGateway;

/**
 * Production-safe placeholder when no real gateway credentials are configured.
 */
class UnconfiguredPaymentGateway implements PaymentGateway
{
    public function charge(PaymentChargeRequest $request): PaymentChargeResult
    {
        return PaymentChargeResult::failure(
            'بوابة الدفع غير مُعدّة بعد. أضف مفاتيح الـ API واربط التنفيذ الحقيقي على PaymentGateway.',
            'unconfigured',
        );
    }
}
