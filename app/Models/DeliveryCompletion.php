<?php

namespace App\Models;

use Database\Factories\DeliveryCompletionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One delivered order in a driver's log, kept with the delivery fee at the time so the owner can settle with the driver.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $driver_name
 * @property string $order_kind
 * @property string $order_ref
 * @property string|null $customer_name
 * @property string|null $payment_method_label
 * @property string $order_total
 * @property string $delivery_fee
 * @property Carbon $delivered_at
 */
#[Fillable([
    'user_id',
    'driver_name',
    'order_kind',
    'order_ref',
    'customer_name',
    'payment_method_label',
    'order_total',
    'delivery_fee',
    'delivered_at',
])]
class DeliveryCompletion extends Model
{
    /** @use HasFactory<DeliveryCompletionFactory> */
    use HasFactory;

    public const KIND_WEB = 'web';

    public const KIND_POS = 'pos';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_total' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'delivered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
