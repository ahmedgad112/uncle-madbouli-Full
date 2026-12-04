<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\DeliveryCompletion;
use App\Models\DeliveryDriverUpdate;
use App\Models\DesktopDeliveryOrder;
use App\Models\Order;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DeliveryOrderService
{
    /**
     * @var array<string, string>
     */
    private const POS_STATUS_LABELS = [
        'pending' => 'في انتظار التحضير',
        'preparing' => 'قيد التحضير',
        'out_for_delivery' => 'خرج للتوصيل',
        'completed' => 'تم التسليم',
        'cancelled' => 'ملغي',
    ];

    /**
     * @var array<string, string>
     */
    private const POS_PAYMENT_LABELS = [
        'cash' => 'كاش',
        'visa' => 'فيزا',
        'instapay' => 'إنستا باي',
        'wallet' => 'محفظة',
        'online' => 'دفع إلكتروني',
    ];

    /**
     * Orders assigned to the delivery user that still need a delivery, plus today's delivered ones.
     * Website orders and POS-created orders come back in one list, newest first.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function activeOrdersFor(User $user): Collection
    {
        $websiteOrders = Order::query()
            ->with(['customer', 'branch:id,name,phone,address', 'items.product:id,name,unit_type'])
            ->where('delivery_user_id', $user->id)
            ->where(function ($query): void {
                $query->whereIn('status', [
                    OrderStatus::Assigned,
                    OrderStatus::Preparing,
                    OrderStatus::OutForDelivery,
                ])->orWhere(function ($query): void {
                    $query->where('status', OrderStatus::Delivered)
                        ->whereDate('updated_at', today());
                });
            })
            ->get()
            ->map(fn (Order $order): array => $this->format($order));

        $posOrders = DesktopDeliveryOrder::query()
            ->where('delivery_user_id', $user->id)
            ->where('status', '!=', DesktopDeliveryOrder::STATUS_CANCELLED)
            ->where(function ($query): void {
                $query->where(function ($query): void {
                    $query->where('status', '!=', DesktopDeliveryOrder::STATUS_COMPLETED)
                        ->whereNull('driver_status');
                })->orWhere(function ($query): void {
                    $query->whereDate('updated_at', today());
                });
            })
            ->get()
            ->map(fn (DesktopDeliveryOrder $order): array => $this->formatDesktopOrder($order));

        return $websiteOrders
            ->concat($posOrders)
            ->sortByDesc('created_at')
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    public function format(Order $order): array
    {
        $order->loadMissing(['customer', 'branch:id,name,phone,address', 'items.product:id,name,unit_type']);

        return [
            'id' => $order->id,
            'kind' => 'web',
            'key' => 'web-'.$order->id,
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->customerLabelFor($order->fulfillment_type),
            'can_complete' => $order->status->canBeCompletedByDelivery(),
            'payment_method_label' => $order->payment_method_label,
            'collect_cash' => ! Order::paymentMethodRequiresTransferProof($order->payment_method),
            'subtotal' => $order->subtotal,
            'delivery_fee' => $order->delivery_fee,
            'discount_amount' => $order->discount_amount,
            'total_amount' => $order->total_amount,
            'order_notes' => $order->order_notes,
            'created_at' => $order->created_at?->toIso8601String(),
            'customer' => [
                'name' => $order->customer?->name,
                'phone' => $order->customer?->phone,
                'secondary_phone' => $order->customer?->secondary_phone,
                'address' => $order->customer?->address,
            ],
            'branch' => $order->branch?->only(['name', 'phone', 'address']),
            'items' => $order->items->map(fn ($item): array => [
                'id' => $item->id,
                'product_name' => $item->product?->name,
                'unit_type' => $item->product?->unit_type?->value,
                'size_label' => $item->size_label,
                'addons' => $item->addons ?? [],
                'notes' => $item->notes,
                'quantity_or_weight' => $item->quantity_or_weight,
                'unit_price' => $item->unit_price,
                'total_price' => $item->total_price,
            ])->values()->all(),
        ];
    }

    /**
     * Formats a POS-created order in the same shape as a website order so one list can show both.
     *
     * @return array<string, mixed>
     */
    public function formatDesktopOrder(DesktopDeliveryOrder $order): array
    {
        $isDelivered = $order->driver_status === DesktopDeliveryOrder::DRIVER_STATUS_DELIVERED
            || $order->status === DesktopDeliveryOrder::STATUS_COMPLETED;

        $status = $isDelivered ? 'delivered' : $order->status;

        return [
            'id' => $order->id,
            'kind' => 'pos',
            'key' => 'pos-'.$order->id,
            'order_number' => $order->order_ref,
            'status' => $status,
            'status_label' => $isDelivered
                ? self::POS_STATUS_LABELS['completed']
                : (self::POS_STATUS_LABELS[$order->status] ?? $order->status),
            'can_complete' => ! $order->isClosed(),
            'payment_method_label' => self::POS_PAYMENT_LABELS[$order->payment_method] ?? 'كاش عند الاستلام',
            'collect_cash' => (float) $order->cash_to_collect > 0,
            'subtotal' => $order->subtotal,
            'delivery_fee' => $order->delivery_fee,
            'discount_amount' => $order->discount_amount,
            'total_amount' => $order->total_amount,
            'order_notes' => $order->order_notes,
            'created_at' => ($order->ordered_at ?? $order->created_at)?->toIso8601String(),
            'customer' => [
                'name' => $order->customer_name,
                'phone' => $order->customer_phone,
                'secondary_phone' => null,
                'address' => $order->delivery_address,
            ],
            'branch' => null,
            'items' => collect($order->items)->values()->map(fn (array $item, int $index): array => [
                'id' => $index + 1,
                'product_name' => $item['name'] ?? null,
                'unit_type' => null,
                'size_label' => null,
                'addons' => [],
                'notes' => $item['notes'] ?? null,
                'quantity_or_weight' => (string) ($item['quantity'] ?? 1),
                'unit_price' => (string) ($item['unit_price'] ?? 0),
                'total_price' => (string) ($item['subtotal'] ?? 0),
            ])->all(),
        ];
    }

    /**
     * Marks the order delivered only when it is assigned to this delivery user and is ready to deliver.
     */
    public function markDelivered(Order $order, User $deliveryUser): bool
    {
        $completableStatuses = array_values(array_filter(
            OrderStatus::cases(),
            fn (OrderStatus $status): bool => $status->canBeCompletedByDelivery(),
        ));

        $updated = Order::query()
            ->whereKey($order->getKey())
            ->where('delivery_user_id', $deliveryUser->id)
            ->whereIn('status', $completableStatuses)
            ->update(['status' => OrderStatus::Delivered]);

        if ($updated === 0) {
            return false;
        }

        DeliveryDriverUpdate::query()->create([
            'order_ref' => $order->order_number,
            'status' => DesktopDeliveryOrder::DRIVER_STATUS_DELIVERED,
            'user_id' => $deliveryUser->id,
        ]);

        $order->loadMissing('customer');

        $this->recordCompletion($deliveryUser, [
            'order_kind' => DeliveryCompletion::KIND_WEB,
            'order_ref' => $order->order_number,
            'customer_name' => $order->customer?->name,
            'payment_method_label' => $order->payment_method_label ?? 'كاش',
            'order_total' => $order->total_amount,
            'delivery_fee' => $order->delivery_fee,
        ]);

        app(ActivityLogger::class)->log(
            action: 'order.delivered',
            description: "Order delivered: {$order->order_number}",
            subject: $order,
            user: $deliveryUser,
        );

        return true;
    }

    /**
     * Marks a POS-created order delivered and queues the step for the desktop POS to pick up.
     */
    public function markDesktopOrderDelivered(DesktopDeliveryOrder $order, User $deliveryUser): bool
    {
        return DB::transaction(function () use ($order, $deliveryUser): bool {
            $updated = DesktopDeliveryOrder::query()
                ->whereKey($order->getKey())
                ->where('delivery_user_id', $deliveryUser->id)
                ->whereNull('driver_status')
                ->whereNotIn('status', [
                    DesktopDeliveryOrder::STATUS_COMPLETED,
                    DesktopDeliveryOrder::STATUS_CANCELLED,
                ])
                ->update([
                    'driver_status' => DesktopDeliveryOrder::DRIVER_STATUS_DELIVERED,
                    'driver_status_at' => now(),
                ]);

            if ($updated === 0) {
                return false;
            }

            DeliveryDriverUpdate::query()->create([
                'order_ref' => $order->order_ref,
                'status' => DesktopDeliveryOrder::DRIVER_STATUS_DELIVERED,
                'user_id' => $deliveryUser->id,
            ]);

            $this->recordCompletion($deliveryUser, [
                'order_kind' => DeliveryCompletion::KIND_POS,
                'order_ref' => $order->order_ref,
                'customer_name' => $order->customer_name,
                'payment_method_label' => self::POS_PAYMENT_LABELS[$order->payment_method] ?? 'كاش عند الاستلام',
                'order_total' => $order->total_amount,
                'delivery_fee' => $order->delivery_fee,
            ]);

            return true;
        });
    }

    /**
     * Writes the delivered order into the driver's log once, keeping the delivery fee as it was at delivery time.
     *
     * @param  array<string, mixed>  $details
     */
    private function recordCompletion(User $deliveryUser, array $details): void
    {
        DeliveryCompletion::query()->firstOrCreate(
            [
                'order_kind' => $details['order_kind'],
                'order_ref' => $details['order_ref'],
            ],
            [
                'user_id' => $deliveryUser->id,
                'driver_name' => $deliveryUser->name,
                'customer_name' => $details['customer_name'],
                'payment_method_label' => $details['payment_method_label'],
                'order_total' => $details['order_total'],
                'delivery_fee' => $details['delivery_fee'],
                'delivered_at' => now(),
            ],
        );
    }

    /**
     * How many orders the driver delivered today. This is the only figure drivers see about themselves.
     */
    public function deliveredTodayCount(User $driver): int
    {
        return DeliveryCompletion::query()
            ->where('user_id', $driver->id)
            ->whereDate('delivered_at', today())
            ->count();
    }

    /**
     * The driver's delivered-orders log for the range, grouped by day, with today's count and earnings.
     *
     * @return array<string, mixed>
     */
    public function profileFor(User $driver, CarbonInterface $from, CarbonInterface $to): array
    {
        $completions = DeliveryCompletion::query()
            ->where('user_id', $driver->id)
            ->whereBetween('delivered_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderByDesc('delivered_at')
            ->get();

        $days = $completions
            ->groupBy(fn (DeliveryCompletion $completion): string => $completion->delivered_at->toDateString())
            ->map(fn (Collection $dayOrders, string $date): array => [
                'date' => $date,
                'count' => $dayOrders->count(),
                'earnings' => $this->sumFees($dayOrders),
                'orders' => $dayOrders->map(fn (DeliveryCompletion $completion): array => [
                    'id' => $completion->id,
                    'order_number' => $completion->order_ref,
                    'kind' => $completion->order_kind,
                    'customer_name' => $completion->customer_name,
                    'payment_method_label' => $completion->payment_method_label,
                    'order_total' => $completion->order_total,
                    'delivery_fee' => $completion->delivery_fee,
                    'delivered_at' => $completion->delivered_at->toIso8601String(),
                ])->values()->all(),
            ])
            ->values()
            ->all();

        $todayOrders = DeliveryCompletion::query()
            ->where('user_id', $driver->id)
            ->whereDate('delivered_at', today())
            ->get();

        $allOrders = DeliveryCompletion::query()->where('user_id', $driver->id)->get(['delivery_fee']);

        return [
            'today' => [
                'date' => today()->toDateString(),
                'count' => $todayOrders->count(),
                'earnings' => $this->sumFees($todayOrders),
            ],
            'all_time' => [
                'count' => $allOrders->count(),
                'earnings' => $this->sumFees($allOrders),
            ],
            'range' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'count' => $completions->count(),
                'earnings' => $this->sumFees($completions),
            ],
            'days' => $days,
        ];
    }

    /**
     * @param  Collection<int, DeliveryCompletion>  $completions
     */
    private function sumFees(Collection $completions): string
    {
        return number_format((float) $completions->sum(fn (DeliveryCompletion $completion): float => (float) $completion->delivery_fee), 2, '.', '');
    }
}
