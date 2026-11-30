<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Collection;

class DesktopAlertFeedService
{
    /**
     * @return array{
     *     orders: list<array<string, mixed>>,
     *     customers: list<array<string, mixed>>,
     *     cursors: array{order_id: int, customer_id: int}
     * }
     */
    public function feed(int $afterOrderId = 0, int $afterCustomerId = 0, int $limit = 50): array
    {
        $limit = max(1, min($limit, 100));
        $todayStart = now()->startOfDay();

        $orders = Order::query()
            ->with([
                'customer:id,name,phone,address,governorate_id,area_id',
                'customer.governorate:id,name',
                'customer.area:id,name',
                'branch:id,name',
                'items.product:id,name',
            ])
            ->where('created_at', '>=', $todayStart)
            ->where('id', '>', $afterOrderId)
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn (Order $order): array => $this->formatOrder($order))
            ->values()
            ->all();

        // Customers are sent from any date: every website account must reach the desktop once.
        // Orders stay limited to today so old history never gets re-imported as live orders.
        $customers = Customer::query()
            ->with(['governorate:id,name', 'area:id,name'])
            ->where('id', '>', $afterCustomerId)
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn (Customer $customer): array => $this->formatCustomer($customer))
            ->values()
            ->all();

        return [
            'orders' => $orders,
            'customers' => $customers,
            'cursors' => [
                'order_id' => $this->maxId($orders, $afterOrderId),
                'customer_id' => $this->maxId($customers, $afterCustomerId),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatOrder(Order $order): array
    {
        $customer = $order->customer;

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'fulfillment_type' => $order->fulfillment_type->value,
            'fulfillment_type_label' => $order->fulfillment_type->label(),
            'payment_method' => $order->payment_method,
            'payment_method_label' => $order->payment_method_label,
            'payment_account' => $order->payment_account,
            'payment_sender_number' => $order->payment_sender_number,
            'payment_reference' => $order->payment_reference,
            'payment_proof_url' => $order->paymentProofUrl(),
            'subtotal' => (float) $order->subtotal,
            'discount_amount' => (float) ($order->discount_amount ?? 0),
            'delivery_fee' => (float) $order->delivery_fee,
            'total_amount' => (float) $order->total_amount,
            'order_notes' => $order->order_notes,
            'branch' => $order->branch?->only(['id', 'name']),
            'customer' => $customer === null ? null : [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'address' => $customer->address,
                'governorate' => $customer->governorate?->name,
                'area' => $customer->area?->name,
            ],
            'items' => $order->items
                ->map(fn (OrderItem $item): array => [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product?->name,
                    'size_label' => $item->size_label,
                    'quantity_or_weight' => $item->quantity_or_weight,
                    'unit_price' => (float) $item->unit_price,
                    'total_price' => (float) $item->total_price,
                    'notes' => $item->notes,
                ])
                ->values()
                ->all(),
            'created_at' => $order->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatCustomer(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'secondary_phone' => $customer->secondary_phone,
            'email' => $customer->email,
            'address' => $customer->address,
            'governorate' => $customer->governorate?->name,
            'area' => $customer->area?->name,
            'created_at' => $customer->created_at?->toIso8601String(),
        ];
    }

    /**
     * @param  list<array{id: int}>|Collection<int, array{id: int}>  $rows
     */
    private function maxId(array|Collection $rows, int $fallback): int
    {
        if (count($rows) === 0) {
            return $fallback;
        }

        return (int) max(array_column(is_array($rows) ? $rows : $rows->all(), 'id'));
    }
}
