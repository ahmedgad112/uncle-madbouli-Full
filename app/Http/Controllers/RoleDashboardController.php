<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RoleDashboardController extends Controller
{
    /**
     * Sends each staff account to the home screen for their role.
     * /dashboard must never hard-redirect every user to admin (pilots get 403 there).
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        return redirect()->route($user->dashboardRoute());
    }
}
