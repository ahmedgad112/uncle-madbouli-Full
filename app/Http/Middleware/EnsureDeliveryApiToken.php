<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\DeliveryApiToken;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeliveryApiToken
{
    /**
     * Resolves the delivery account from a Bearer token. The role is checked on every request,
     * so changing or removing the account's delivery role cuts off its API access immediately.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $plainTextToken = $request->bearerToken();

        if (! is_string($plainTextToken) || $plainTextToken === '') {
            abort(Response::HTTP_UNAUTHORIZED, 'غير مصرح. سجّل الدخول أولاً.');
        }

        $token = DeliveryApiToken::query()
            ->with('user')
            ->where('token_hash', DeliveryApiToken::hash($plainTextToken))
            ->first();

        $user = $token?->user;

        if (! $user instanceof User || ! $user->is_active || ! $user->hasRole(UserRole::Delivery)) {
            abort(Response::HTTP_UNAUTHORIZED, 'انتهت الجلسة أو الحساب غير مصرح له. سجّل الدخول من جديد.');
        }

        $token->forceFill(['last_used_at' => now()])->save();

        $request->setUserResolver(fn (): User => $user);

        return $next($request);
    }
}
