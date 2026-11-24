<?php

namespace App\Services;

use App\Models\DiscountCode;
use Illuminate\Contracts\Session\Session;
use Illuminate\Validation\ValidationException;

class DiscountCodeService
{
    private const SESSION_KEY = 'checkout_discount_code_id';

    public function __construct(private Session $session) {}

    public function apply(string $rawCode, float $subtotal): DiscountCode
    {
        $discountCode = $this->findUsableCode($rawCode);

        if ($discountCode === null) {
            throw ValidationException::withMessages([
                'code' => 'كود الخصم غير صالح أو منتهي.',
            ]);
        }

        $this->session->put(self::SESSION_KEY, $discountCode->id);

        return $discountCode;
    }

    public function remove(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    public function clear(): void
    {
        $this->remove();
    }

    public function getAppliedCode(): ?DiscountCode
    {
        $id = $this->session->get(self::SESSION_KEY);

        if (! is_int($id) && ! is_string($id)) {
            return null;
        }

        $discountCode = DiscountCode::query()->find((int) $id);

        if ($discountCode === null || ! $discountCode->isUsable()) {
            $this->remove();

            return null;
        }

        return $discountCode;
    }

    /**
     * @return array{code: string, discount_percentage: float, discount_amount: float, total: float}|null
     */
    public function summary(float $subtotal, float $deliveryFee = 0): ?array
    {
        $discountCode = $this->getAppliedCode();

        if ($discountCode === null) {
            return null;
        }

        $discountAmount = $discountCode->calculateDiscount($subtotal);

        return [
            'code' => $discountCode->code,
            'discount_percentage' => (float) $discountCode->discount_percentage,
            'discount_amount' => $discountAmount,
            'total' => round(max(0, $subtotal - $discountAmount + $deliveryFee), 2),
        ];
    }

    public function findUsableCode(string $rawCode): ?DiscountCode
    {
        $code = DiscountCode::normalizeCode($rawCode);

        if ($code === '') {
            return null;
        }

        $discountCode = DiscountCode::query()->where('code', $code)->first();

        if ($discountCode === null || ! $discountCode->isUsable()) {
            return null;
        }

        return $discountCode;
    }
}
