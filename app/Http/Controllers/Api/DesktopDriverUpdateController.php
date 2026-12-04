<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeliveryDriverUpdate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DesktopDriverUpdateController extends Controller
{
    /**
     * Steps drivers tapped on the website (currently "delivered"), oldest first, after the given cursor.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'after_id' => ['nullable', 'integer', 'min:0'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $updates = DeliveryDriverUpdate::query()
            ->where('id', '>', $validated['after_id'] ?? 0)
            ->orderBy('id')
            ->limit($validated['limit'] ?? 100)
            ->get();

        return response()->json([
            'updates' => $updates->map(fn (DeliveryDriverUpdate $update): array => [
                'id' => $update->id,
                'order_ref' => $update->order_ref,
                'status' => $update->status,
                'at' => $update->created_at?->format('Y-m-d\TH:i:s'),
            ])->values(),
        ]);
    }
}
