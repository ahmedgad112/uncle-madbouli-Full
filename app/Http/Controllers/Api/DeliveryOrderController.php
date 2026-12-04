<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteDeliveryRequest;
use App\Http\Requests\CompleteDesktopDeliveryRequest;
use App\Models\DesktopDeliveryOrder;
use App\Models\Order;
use App\Models\User;
use App\Services\DeliveryOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DeliveryOrderController extends Controller
{
    public function index(Request $request, DeliveryOrderService $deliveryOrders): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'orders' => $deliveryOrders->activeOrdersFor($user)->values(),
        ]);
    }

    public function show(Request $request, Order $order, DeliveryOrderService $deliveryOrders): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($order->delivery_user_id === $user->id, Response::HTTP_NOT_FOUND);

        return response()->json([
            'order' => $deliveryOrders->format($order),
        ]);
    }

    public function complete(CompleteDeliveryRequest $request, Order $order, DeliveryOrderService $deliveryOrders): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $deliveryOrders->markDelivered($order, $user)) {
            return response()->json([
                'message' => 'لا يمكن تأكيد تسليم هذا الطلب في حالته الحالية.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'order' => $deliveryOrders->format($order->refresh()),
        ]);
    }

    public function completeDesktopOrder(CompleteDesktopDeliveryRequest $request, DesktopDeliveryOrder $desktopOrder, DeliveryOrderService $deliveryOrders): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $deliveryOrders->markDesktopOrderDelivered($desktopOrder, $user)) {
            return response()->json([
                'message' => 'لا يمكن تأكيد تسليم هذا الطلب في حالته الحالية.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'order' => $deliveryOrders->formatDesktopOrder($desktopOrder->refresh()),
        ]);
    }
}
