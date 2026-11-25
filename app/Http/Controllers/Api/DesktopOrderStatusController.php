<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DesktopOrderStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DesktopOrderStatusController extends Controller
{
    public function __invoke(Request $request, string $orderNumber, DesktopOrderStatusService $service): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:preparing,out_for_delivery,delivered'],
        ]);

        $order = $service->updateByOrderNumber(
            orderNumber: $orderNumber,
            status: $validated['status'],
        );

        return response()->json([
            'order' => $order,
        ]);
    }
}
