<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DeliveryLoginRequest;
use App\Models\DeliveryApiToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DeliveryAuthController extends Controller
{
    /**
     * Exchanges a delivery account's email and password for a Bearer token.
     * Accounts with two-factor authentication are refused: the API has no second-factor step.
     */
    public function login(DeliveryLoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $login = mb_strtolower(trim($validated['login']));

        $user = User::query()
            ->where(function ($query) use ($login): void {
                $query->whereRaw('LOWER(email) = ?', [$login])
                    ->orWhere('username', $login);
            })
            ->first();

        if ($user === null || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'هذا الحساب غير مفعّل. راجع حالة الطيار من لوحة التحكم.',
            ], 403);
        }

        if (! $user->hasRole(UserRole::Delivery)) {
            return response()->json([
                'message' => 'هذا الحساب ليس حساب دليفري.',
            ], 403);
        }

        if ($user->two_factor_confirmed_at !== null) {
            return response()->json([
                'message' => 'هذا الحساب مفعّل عليه التحقق بخطوتين ولا يمكنه الدخول من تطبيق الدليفري.',
            ], 403);
        }

        $plainTextToken = Str::random(64);

        $user->deliveryApiTokens()->create([
            'token_hash' => DeliveryApiToken::hash($plainTextToken),
        ]);

        return response()->json([
            'token' => $plainTextToken,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        DeliveryApiToken::query()
            ->where('token_hash', DeliveryApiToken::hash((string) $request->bearerToken()))
            ->delete();

        return response()->json([
            'message' => 'تم تسجيل الخروج.',
        ]);
    }
}
