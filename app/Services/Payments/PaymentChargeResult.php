<?php

namespace App\Services\Payments;

readonly class PaymentChargeResult
{
    public function __construct(
        public bool $successful,
        public ?string $transactionId = null,
        public ?string $message = null,
        public ?string $rawStatus = null,
    ) {}

    public static function success(string $transactionId, ?string $message = null, ?string $rawStatus = 'paid'): self
    {
        return new self(
            successful: true,
            transactionId: $transactionId,
            message: $message,
            rawStatus: $rawStatus,
        );
    }

    public static function failure(string $message, ?string $rawStatus = 'failed'): self
    {
        return new self(
            successful: false,
            transactionId: null,
            message: $message,
            rawStatus: $rawStatus,
        );
    }
}
