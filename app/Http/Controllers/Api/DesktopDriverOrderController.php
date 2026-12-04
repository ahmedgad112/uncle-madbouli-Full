<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpsertDesktopDriverOrderRequest;
use App\Models\DesktopDeliveryOrder;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\Response;

class DesktopDriverOrderController extends Controller
{
    private const POS_REF_PREFIX = 'pos-';

    /**
     * Gives an order to a driver's website account, or takes it away when no driver is sent.
     * "pos-{id}" refs are POS-only orders stored here; any other ref is a website order number.
     * The driver's delivery page picks the change up on its next poll.
     */
    public function __invoke(UpsertDesktopDriverOrderRequest $request, string $orderRef): JsonResponse
    {
        $validated = $request->validated();

        $driverUser = filled($validated['driver_id'] ?? null)
            ? User::query()
                ->where('desktop_driver_id', $validated['driver_id'])
                ->where('role', UserRole::Delivery->value)
                ->where('is_active', true)
                ->first()
            : null;

        if (str_starts_with($orderRef, self::POS_REF_PREFIX)) {
            return $this->syncPosOrder($orderRef, $validated, $driverUser);
        }

        return $this->syncWebsiteOrder($orderRef, $driverUser);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncPosOrder(string $orderRef, array $validated, ?User $driverUser): JsonResponse
    {
        $order = DesktopDeliveryOrder::query()->where('order_ref', $orderRef)->first();

        if ($order === null && $driverUser === null) {
            return response()->json(['assigned' => false]);
        }

        $total = (float) ($validated['total'] ?? 0);
        $deliveryFee = (float) ($validated['delivery_fee'] ?? 0);
        $discount = (float) ($validated['discount'] ?? 0);
        $subtotal = (float) ($validated['subtotal'] ?? max($total - $deliveryFee + $discount, 0));

        $attributes = [
            'pos_order_id' => $validated['order_number'] ?? null,
            'delivery_user_id' => $driverUser?->id,
            'status' => $validated['status'],
            'order_type' => $validated['order_type'] ?? null,
            'customer_name' => $validated['customer_name'] ?? null,
            'customer_phone' => $validated['customer_phone'] ?? null,
            'delivery_address' => $validated['delivery_address'] ?? null,
            'order_notes' => $validated['notes'] ?? null,
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'delivery_fee' => $deliveryFee,
            'total_amount' => $total,
            'cash_to_collect' => (float) ($validated['cash_to_collect'] ?? 0),
            'payment_method' => $validated['payment_method'] ?? null,
            'items' => array_map(
                fn (array $item): array => Arr::only($item, ['name', 'quantity', 'unit_price', 'subtotal', 'notes']),
                $validated['items'] ?? [],
            ),
            'ordered_at' => $validated['created_at'] ?? now(),
        ];

        if ($order === null) {
            $order = DesktopDeliveryOrder::query()->create(['order_ref' => $orderRef, ...$attributes]);
        } else {
            if ($order->delivery_user_id !== $driverUser?->id) {
                $attributes['driver_status'] = null;
                $attributes['driver_status_at'] = null;
            }

            $order->update($attributes);
        }

        return response()->json([
            'assigned' => $driverUser !== null,
            'order_ref' => $order->order_ref,
            'delivery_user_id' => $order->delivery_user_id,
        ]);
    }

    private function syncWebsiteOrder(string $orderNumber, ?User $driverUser): JsonResponse
    {
        $order = Order::query()->where('order_number', $orderNumber)->first();

        abort_if($order === null, Response::HTTP_NOT_FOUND, 'الطلب غير موجود على الموقع.');

        if ($order->delivery_user_id !== $driverUser?->id) {
            $order->forceFill(['delivery_user_id' => $driverUser?->id])->save();
        }

        return response()->json([
            'assigned' => $driverUser !== null,
            'order_ref' => $order->order_number,
            'delivery_user_id' => $order->delivery_user_id,
        ]);
    }
}
