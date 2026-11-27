<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DesktopOrderStatusService
{
    /**
     * @var array<string, list<OrderStatus>>
     */
    private const ALLOWED_FROM = [
        'preparing' => [
            OrderStatus::Pending,
            OrderStatus::Assigned,
            OrderStatus::Preparing,
        ],
        'out_for_delivery' => [
            OrderStatus::Pending,
            OrderStatus::Assigned,
            OrderStatus::Preparing,
            OrderStatus::OutForDelivery,
        ],
        'delivered' => [
            OrderStatus::Preparing,
            OrderStatus::OutForDelivery,
            OrderStatus::Delivered,
        ],
    ];

    /**
     * @return array{id: int, order_number: string, status: string, status_label: string}
     */
    public function updateByOrderNumber(string $orderNumber, string $status): array
    {
        $target = OrderStatus::tryFrom($status);

        if ($target === null || ! array_key_exists($target->value, self::ALLOWED_FROM)) {
            throw ValidationException::withMessages([
                'status' => 'Unsupported desktop status.',
            ]);
        }

        // Lock the row so two simultaneous desktop/website updates cannot both pass the
        // transition check and overwrite each other (required for concurrent API calls on MySQL).
        return DB::transaction(function () use ($orderNumber, $target): array {
            $order = Order::query()
                ->where('order_number', $orderNumber)
                ->lockForUpdate()
                ->first();

            if ($order === null) {
                throw ValidationException::withMessages([
                    'order_number' => 'Order not found.',
                ]);
            }

            if ($order->status === OrderStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'status' => 'Cancelled orders cannot be updated from desktop.',
                ]);
            }

            $allowedFrom = self::ALLOWED_FROM[$target->value];

            if (! in_array($order->status, $allowedFrom, true)) {
                throw ValidationException::withMessages([
                    'status' => "Cannot change order from {$order->status->value} to {$target->value}.",
                ]);
            }

            if ($order->status !== $target) {
                $order->update(['status' => $target]);
            }

            return [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
            ];
        });
    }
}
