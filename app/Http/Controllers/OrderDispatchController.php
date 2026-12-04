<?php

namespace App\Http\Controllers;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Http\Requests\AssignBranchRequest;
use App\Http\Requests\AssignDeliveryRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class OrderDispatchController extends Controller
{
    public function assignBranch(AssignBranchRequest $request, Order $order): RedirectResponse
    {
        if ($order->status === OrderStatus::Delivered || $order->status === OrderStatus::Cancelled) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Cannot reassign a completed or cancelled order.',
            ]);

            return back();
        }

        $order->update([
            'branch_id' => $request->validated('branch_id'),
            'status' => OrderStatus::Assigned,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Order {$order->order_number} assigned to branch.",
        ]);

        return back();
    }

    public function assignDelivery(AssignDeliveryRequest $request, Order $order, ActivityLogger $logger): RedirectResponse
    {
        if ($order->status === OrderStatus::Delivered || $order->status === OrderStatus::Cancelled) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'لا يمكن تعيين دليفري لطلب مكتمل أو ملغي.',
            ]);

            return back();
        }

        if ($order->fulfillment_type !== FulfillmentType::Delivery) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'تعيين الدليفري متاح لطلبات التوصيل فقط.',
            ]);

            return back();
        }

        $deliveryUserId = $request->validated('delivery_user_id');
        $order->update(['delivery_user_id' => $deliveryUserId]);

        $deliveryUser = $deliveryUserId !== null ? User::query()->find($deliveryUserId) : null;

        $logger->log(
            action: 'order.delivery_assigned',
            description: $deliveryUser !== null
                ? "Order {$order->order_number} assigned to delivery: {$deliveryUser->name}"
                : "Order {$order->order_number} delivery unassigned",
            subject: $order,
            properties: ['delivery_user_id' => $deliveryUserId],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $deliveryUser !== null
                ? "تم تعيين {$deliveryUser->name} لتوصيل الطلب {$order->order_number}."
                : "تم إلغاء تعيين الدليفري للطلب {$order->order_number}.",
        ]);

        return back();
    }
}
