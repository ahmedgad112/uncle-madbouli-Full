<?php

namespace App\Enums;

/**
 * Built-in payment method keys used as defaults in shop settings.
 * Custom methods can still be added from admin with any unique key.
 */
enum PaymentMethod: string
{
    case CashOnDelivery = 'cash_on_delivery';
    case Instapay = 'instapay';
    case VodafoneCash = 'vodafone_cash';
    case Visa = 'visa';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::CashOnDelivery => 'كاش عند التوصيل',
            self::Instapay => 'إنستا باي',
            self::VodafoneCash => 'فودافون كاش',
            self::Visa => 'دفع فيزا',
        };
    }

    /**
     * @return list<array{key: string, label: string, account_number: string|null, is_enabled: bool}>
     */
    public static function defaultSettings(): array
    {
        return array_map(
            fn (self $method): array => [
                'key' => $method->value,
                'label' => $method->label(),
                'account_number' => null,
                'is_enabled' => true,
            ],
            self::cases(),
        );
    }
}
