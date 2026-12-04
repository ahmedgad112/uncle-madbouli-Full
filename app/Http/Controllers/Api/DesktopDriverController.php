<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpsertDesktopDriverRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\DriverDefaultPassword;
use Illuminate\Http\JsonResponse;

class DesktopDriverController extends Controller
{
    /**
     * Creates or updates the delivery account of a driver saved in the desktop POS.
     * The account is visible on the staff page right away and can log in to the delivery API.
     * A new account created without a password gets the default one, returned once as generated_password.
     */
    public function __invoke(UpsertDesktopDriverRequest $request, int $driverId, ActivityLogger $logger): JsonResponse
    {
        $validated = $request->validated();

        $user = User::query()->where('desktop_driver_id', $driverId)->first();

        $attributes = [
            'name' => $validated['name'],
            'role' => UserRole::Delivery->value,
            'branch_id' => null,
            'is_active' => $validated['is_active'],
            'desktop_driver_id' => $driverId,
        ];

        if (filled($validated['username'] ?? null)) {
            $attributes['username'] = $validated['username'];
        }

        if (filled($validated['phone'] ?? null)) {
            $attributes['phone'] = $validated['phone'];
        }

        if (filled($validated['password'] ?? null)) {
            $attributes['password'] = $validated['password'];
        }

        $generatedPassword = null;

        if ($user === null) {
            if (blank($attributes['password'] ?? null)) {
                $generatedPassword = DriverDefaultPassword::generate();
                $attributes['password'] = $generatedPassword;
            }

            $user = User::query()->create($attributes);
            $action = 'user.created';
        } else {
            $user->update($attributes);
            $action = 'user.updated';
        }

        if (! $user->is_active) {
            $user->deliveryApiTokens()->delete();
        }

        $logger->log(
            action: $action,
            description: "Delivery account synced from desktop: {$user->name}",
            subject: $user,
        );

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'phone' => $user->phone,
                'is_active' => $user->is_active,
            ],
            'generated_password' => $generatedPassword,
        ]);
    }
}
