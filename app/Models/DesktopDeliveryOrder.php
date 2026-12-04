<?php

namespace App\Models;

use Database\Factories\DesktopDeliveryOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A delivery order created in the desktop POS and handed to a driver's website account.
 *
 * @property int $id
 * @property string $order_ref
 * @property int|null $pos_order_id
 * @property int|null $delivery_user_id
 * @property string $status
 * @property string|null $driver_status
 * @property Carbon|null $driver_status_at
 * @property string|null $order_type
 * @property string|null $customer_name
 * @property string|null $customer_phone
 * @property string|null $delivery_address
 * @property string|null $order_notes
 * @property string $subtotal
 * @property string $discount_amount
 * @property string $delivery_fee
 * @property string $total_amount
 * @property string $cash_to_collect
 * @property string|null $payment_method
 * @property list<array<string, mixed>> $items
 * @property Carbon|null $ordered_at
 */
#[Fillable([
    'order_ref',
    'pos_order_id',
    'delivery_user_id',
    'status',
    'driver_status',
    'driver_status_at',
    'order_type',
    'customer_name',
    'customer_phone',
    'delivery_address',
    'order_notes',
    'subtotal',
    'discount_amount',
    'delivery_fee',
    'total_amount',
    'cash_to_collect',
    'payment_method',
    'items',
    'ordered_at',
])]
class DesktopDeliveryOrder extends Model
{
    /** @use HasFactory<DesktopDeliveryOrderFactory> */
    use HasFactory;

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const DRIVER_STATUS_DELIVERED = 'delivered';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'items' => 'array',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'cash_to_collect' => 'decimal:2',
            'driver_status_at' => 'datetime',
            'ordered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function deliveryUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_user_id');
    }

    public function isClosed(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED], true)
            || $this->driver_status === self::DRIVER_STATUS_DELIVERED;
    }
}
