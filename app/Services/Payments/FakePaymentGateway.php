<?php

namespace App\Services\Payments;

use App\Services\PaymentGateway;
use Illuminate\Support\Str;

/**
 * Local/testing stand-in until a real gateway API is wired up.
 *
 * Failure trigger for demos/tests: card number ending in 0000, or CVV 000.
 */
class FakePaymentGateway implements PaymentGateway
{
    public function charge(PaymentChargeRequest $request): PaymentChargeResult
    {
        $digits = $request->cardDigits();
        $cvv = preg_replace('/\D+/', '', $request->cardCvv) ?? '';

        if (str_ends_with($digits, '0000') || $cvv === '000') {
            return PaymentChargeResult::failure(
                'تعذّر خصم البطاقة. تحقق من البيانات أو استخدم بطاقة أخرى.',
                'declined',
            );
        }

        if (strlen($digits) < 12) {
            return PaymentChargeResult::failure(
                'رقم البطاقة غير صالح.',
                'invalid_card',
            );
        }

        return PaymentChargeResult::success(
            transactionId: 'fake_'.Str::lower(Str::random(16)),
            message: 'تم خصم البطاقة بنجاح (وضع تجريبي).',
        );
    }
}
