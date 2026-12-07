<?php

namespace App\Services\Payments;

readonly class PaymentChargeRequest
{
    /**
     * @param  numeric-string|float|int  $amount
     */
    public function __construct(
        public string $amount,
        public string $currency,
        public string $cardNumber,
        public string $cardExpiry,
        public string $cardCvv,
        public string $customerName,
        public string $customerPhone,
        public string $orderReference,
        public string $description = '',
    ) {}

    public function cardDigits(): string
    {
        return preg_replace('/\D+/', '', $this->cardNumber) ?? '';
    }

    public function lastFour(): string
    {
        $digits = $this->cardDigits();

        return strlen($digits) >= 4 ? substr($digits, -4) : $digits;
    }

    /**
     * @return array{month: string, year: string}
     */
    public function expiryParts(): array
    {
        $normalized = preg_replace('/\s+/', '', $this->cardExpiry) ?? '';
        [$month, $year] = array_pad(explode('/', $normalized, 2), 2, '');

        return [
            'month' => str_pad($month, 2, '0', STR_PAD_LEFT),
            'year' => $year,
        ];
    }
}
