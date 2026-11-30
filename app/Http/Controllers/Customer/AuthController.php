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
    public function showLogin(): Response
    {
        return Inertia::render('Customer/Login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('phone', 'password');

        if (! Auth::guard('customer')->attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'phone' => 'رقم الهاتف أو كلمة المرور غير صحيحة.',
            ]);
        }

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

        return redirect()->intended(route('storefront.menu'));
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

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
