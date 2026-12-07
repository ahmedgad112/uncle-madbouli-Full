<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\LoginRequest;
use App\Http\Requests\Customer\RegisterRequest;
use App\Models\Customer;
use App\Models\Governorate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function showLogin(Request $request): Response
    {
        $this->rememberIntendedFromRedirect($request);

        $lockoutUntil = $request->session()->get(LoginRequest::LOCKOUT_SESSION_KEY);
        $lockoutSeconds = LoginRequest::remainingLockoutSeconds(
            is_numeric($lockoutUntil) ? (int) $lockoutUntil : null,
        );

        if ($lockoutSeconds === 0) {
            $request->session()->forget(LoginRequest::LOCKOUT_SESSION_KEY);
        }

        return Inertia::render('Customer/Login', [
            'lockout_seconds' => $lockoutSeconds > 0 ? $lockoutSeconds : null,
        ]);
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $this->rememberIntendedFromRedirect($request);

        $request->authenticate();

        $request->session()->regenerate();

        /** @var Customer $customer */
        $customer = Auth::guard('customer')->user();

        if (blank($customer->governorate_id)) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => 'اختر محافظتك لتحديد سعر التوصيل.',
            ]);

            return redirect()->route('customer.profile');
        }

        return redirect()->intended(route('cart.show'));
    }

    public function showRegister(): Response
    {
        return Inertia::render('Customer/Register', [
            'governorates' => Governorate::toOptions(),
        ]);
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $customer = Customer::query()->create(
            $request->safe()->only(['name', 'phone', 'email', 'address', 'governorate_id', 'area_id', 'password']),
        );

        Auth::guard('customer')->login($customer);

        $request->session()->regenerate();

        return redirect()->intended(route('cart.show'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function rememberIntendedFromRedirect(Request $request): void
    {
        if ($request->session()->has('url.intended')) {
            return;
        }

        $redirect = $request->query('redirect');

        if (! is_string($redirect) || $redirect === '') {
            return;
        }

        if (! str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            return;
        }

        if (str_starts_with($redirect, '/customer/login') || str_starts_with($redirect, '/customer/register')) {
            return;
        }

        $request->session()->put('url.intended', $redirect);
    }
}
