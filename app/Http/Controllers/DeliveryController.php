<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompleteDeliveryRequest;
use App\Http\Requests\CompleteDesktopDeliveryRequest;
use App\Models\DesktopDeliveryOrder;
use App\Models\Order;
use App\Models\User;
use App\Services\DeliveryOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeliveryController extends Controller
{
    public function index(Request $request, DeliveryOrderService $deliveryOrders): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Delivery/Index', [
            'orders' => $deliveryOrders->activeOrdersFor($user),
        ]);
    }

    public function complete(CompleteDeliveryRequest $request, Order $order, DeliveryOrderService $deliveryOrders): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $deliveryOrders->markDelivered($order, $user)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'لا يمكن تأكيد تسليم هذا الطلب في حالته الحالية.',
            ]);

            return back();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "تم تأكيد تسليم الطلب {$order->order_number}.",
        ]);

        return back();
    }

    public function completeDesktopOrder(CompleteDesktopDeliveryRequest $request, DesktopDeliveryOrder $desktopOrder, DeliveryOrderService $deliveryOrders): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $deliveryOrders->markDesktopOrderDelivered($desktopOrder, $user)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'لا يمكن تأكيد تسليم هذا الطلب في حالته الحالية.',
            ]);

            return back();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "تم تأكيد تسليم الطلب {$desktopOrder->order_ref}.",
        ]);

        return back();
    }
}
