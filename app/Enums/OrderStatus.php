<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Assigned = 'assigned';
    case Preparing = 'preparing';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return list<OrderStatus>
     */
    public function cashierTransitions(): array
    {
        return match ($this) {
            self::Assigned => [self::Preparing],
            self::Preparing => [self::OutForDelivery],
            self::OutForDelivery => [self::Delivered],
            default => [],
        };
    }

    public function canBeCompletedByDelivery(): bool
    {
        return in_array($this, [self::Preparing, self::OutForDelivery], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending Dispatch',
            self::Assigned => 'Assigned to Branch',
            self::Preparing => 'Preparing',
            self::OutForDelivery => 'Out for Delivery',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }

    public function customerLabel(): string
    {
        return $this->customerLabelFor(null);
    }

    public function customerLabelFor(?FulfillmentType $fulfillmentType): string
    {
        if ($fulfillmentType === FulfillmentType::Pickup) {
            return match ($this) {
                self::Pending => 'بانتظار التأكيد',
                self::Assigned => 'مُسند لفرع',
                self::Preparing => 'قيد التحضير',
                self::OutForDelivery => 'جاهز للاستلام',
                self::Delivered => 'تم الاستلام',
                self::Cancelled => 'ملغي',
            };
        }

        return match ($this) {
            self::Pending => 'بانتظار التوزيع',
            self::Assigned => 'مُسند لفرع',
            self::Preparing => 'قيد التحضير',
            self::OutForDelivery => 'في الطريق',
            self::Delivered => 'تم التسليم',
            self::Cancelled => 'ملغي',
        };
    }

    /**
     * @return list<OrderStatus>
     */
    public static function customerTimeline(): array
    {
        return [
            self::Pending,
            self::Assigned,
            self::Preparing,
            self::OutForDelivery,
            self::Delivered,
        ];
    }

    public function customerTimelineIndex(): int
    {
        $index = array_search($this, self::customerTimeline(), true);

        return $index === false ? -1 : $index;
    }

    public function isCustomerCancellable(): bool
    {
        return $this === self::Pending;
    }
}
