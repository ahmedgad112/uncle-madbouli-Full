<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DesktopAlertFeedService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DesktopFeedController extends Controller
{
    public function __invoke(Request $request, DesktopAlertFeedService $feed): JsonResponse
    {
        $validated = $request->validate([
            'after_order_id' => ['sometimes', 'integer', 'min:0'],
            'after_customer_id' => ['sometimes', 'integer', 'min:0'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return response()->json(
            $feed->feed(
                afterOrderId: (int) ($validated['after_order_id'] ?? 0),
                afterCustomerId: (int) ($validated['after_customer_id'] ?? 0),
                limit: (int) ($validated['limit'] ?? 50),
            ),
        );
    }
}
