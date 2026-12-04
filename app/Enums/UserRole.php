<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case CallCenter = 'call_center';
    case Cashier = 'cashier';
    case Delivery = 'delivery';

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
            self::Admin => 'مدير',
            self::CallCenter => 'مركز الاتصال',
            self::Cashier => 'كاشير',
            self::Delivery => 'دليفري',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::CallCenter => 'call-center.index',
            self::Cashier => 'cashier.orders',
            self::Delivery => 'delivery.orders',
        };
    }
}
