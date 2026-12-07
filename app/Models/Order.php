<?php

namespace App\Models;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Support\MediaUrl;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $order_number
 * @property int $customer_id
 * @property int|null $created_by_id
 * @property int|null $branch_id
 * @property int|null $delivery_user_id
 * @property FulfillmentType $fulfillment_type
 * @property string|null $payment_method
 * @property string|null $payment_method_label
 * @property string|null $payment_account
 * @property string|null $payment_sender_number
 * @property string|null $payment_reference
 * @property string|null $payment_proof
 * @property PaymentStatus|null $payment_status
 * @property string|null $payment_transaction_id
 * @property OrderStatus $status
 * @property string $subtotal
 * @property string $delivery_fee
 * @property string $total_amount
 * @property string|null $order_notes
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_number',
        'customer_id',
        'created_by_id',
        'branch_id',
        'delivery_user_id',
        'fulfillment_type',
        'payment_method',
        'payment_method_label',
        'payment_account',
        'payment_sender_number',
        'payment_reference',
        'payment_proof',
        'payment_status',
        'payment_transaction_id',
        'status',
        'subtotal',
        'discount_code_id',
        'discount_code',
        'discount_amount',
        'delivery_fee',
        'total_amount',
        'order_notes',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Order $order): void {
            if (filled($order->payment_proof)) {
                Storage::disk('public')->delete($order->payment_proof);
            }
        });
    }

    public static function paymentMethodRequiresTransferProof(?string $paymentMethod): bool
    {
        if (! filled($paymentMethod)) {
            return false;
        }

        return ! in_array($paymentMethod, [
            PaymentMethod::CashOnDelivery->value,
            PaymentMethod::Visa->value,
        ], true);
    }

    public static function paymentMethodRequiresCardDetails(?string $paymentMethod): bool
    {
        return $paymentMethod === PaymentMethod::Visa->value;
    }

    public static function paymentMethodCollectsCashOnDelivery(?string $paymentMethod): bool
    {
        return blank($paymentMethod) || $paymentMethod === PaymentMethod::CashOnDelivery->value;
    }

    public function paymentProofUrl(): ?string
    {
        return MediaUrl::resolve($this->payment_proof);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fulfillment_type' => FulfillmentType::class,
            'payment_status' => PaymentStatus::class,
            'status' => OrderStatus::class,
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function deliveryUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_user_id');
    }

    /**
     * @return BelongsTo<DiscountCode, $this>
     */
    public function discountCode(): BelongsTo
    {
        return $this->belongsTo(DiscountCode::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<ProductReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public static function generateOrderNumber(): string
    {
        $prefix = 'ORD-'.now()->format('Ymd').'-';

        $lastOrder = static::query()
            ->where('order_number', 'like', $prefix.'%')
            ->orderByDesc('order_number')
            ->first();

        $sequence = $lastOrder
            ? ((int) substr($lastOrder->order_number, -4)) + 1
            : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
