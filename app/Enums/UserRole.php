<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case CallCenter = 'call_center';
    case Cashier = 'cashier';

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
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::CallCenter => 'call-center.index',
            self::Cashier => 'cashier.orders',
        };
    }
}
