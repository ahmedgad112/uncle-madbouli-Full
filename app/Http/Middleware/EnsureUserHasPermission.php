<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        foreach ($permissions as $permission) {
            if ($user->can($permission)) {
                return $next($request);
            }
        }

        // Pilots often land on /dashboard → /admin after Fortify's default home.
        // Send them to the delivery screen instead of a dead-end 403 page.
        if (
            $user instanceof User
            && $request->isMethod('GET')
            && ! $request->is('api/*')
            && $user->hasRole(UserRole::Delivery)
        ) {
            return redirect()->route($user->dashboardRoute());
        }

        abort(Response::HTTP_FORBIDDEN, 'You do not have permission to perform this action.');
    }
}
