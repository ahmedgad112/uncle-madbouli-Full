<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $home = $user instanceof User
            ? route($user->dashboardRoute())
            : Fortify::redirects('login');

        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false], 200);
        }

        // A previous guest visit (e.g. /admin) stores url.intended. Delivery accounts must not
        // be sent there — permission middleware would answer 403. Always open the role home.
        $request->session()->forget('url.intended');

        return redirect()->to($home);
    }
}
