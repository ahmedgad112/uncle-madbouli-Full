<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LinkDesktopDriverRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DesktopDeliveryAccountController extends Controller
{
    /**
     * Delivery accounts created on the website that the desktop POS does not know yet.
     * The desktop turns each of them into a driver and links it back with the link endpoint.
     */
    public function index(): JsonResponse
    {
        $accounts = User::query()
            ->where('role', UserRole::Delivery->value)
            ->where('is_active', true)
            ->whereNull('desktop_driver_id')
            ->orderBy('id')
            ->get(['id', 'name', 'username', 'email', 'phone']);

        return response()->json([
            'accounts' => $accounts->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'login' => $user->username ?? $user->email,
                'phone' => $user->phone,
            ])->values(),
        ]);
    }

    /**
     * Ties a website delivery account to the driver the desktop created for it.
     */
    public function link(LinkDesktopDriverRequest $request, int $userId): JsonResponse
    {
        $user = User::query()
            ->where('role', UserRole::Delivery->value)
            ->findOrFail($userId);

        $driverId = $request->integer('driver_id');

        if ($user->desktop_driver_id !== null && $user->desktop_driver_id !== $driverId) {
            return response()->json([
                'message' => 'الحساب ده متربط بطيار تاني في البرنامج.',
            ], 422);
        }

        $user->update(['desktop_driver_id' => $driverId]);

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'desktop_driver_id' => $user->desktop_driver_id,
            ],
        ]);
    }
}
