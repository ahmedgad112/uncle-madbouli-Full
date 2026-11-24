<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    private const LINK_INTENT = 'link';

    public function redirect(): SymfonyRedirectResponse
    {
        return $this->googleDriver()
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    public function link(Request $request): RedirectResponse|SymfonyRedirectResponse
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        if (filled($customer->google_id)) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => 'حساب جوجل مرتبط بالفعل.',
            ]);

            return redirect()->route('customer.profile');
        }

        $request->session()->put('customer_google_oauth_intent', self::LINK_INTENT);

        return $this->redirect();
    }

    public function unlink(Request $request): RedirectResponse
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        if (blank($customer->google_id)) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => 'لا يوجد حساب جوجل مرتبط.',
            ]);

            return redirect()->route('customer.profile');
        }

        if (blank($customer->phone)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'أضف رقم هاتف إلى حسابك قبل فك ربط جوجل حتى تتمكن من تسجيل الدخول.',
            ]);

            return redirect()->route('customer.profile');
        }

        $customer->forceFill([
            'google_id' => null,
        ])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم فك ربط حساب جوجل.',
        ]);

        return redirect()->route('customer.profile');
    }

    public function callback(Request $request): RedirectResponse
    {
        $isLinking = $request->user('customer') !== null
            && $request->session()->pull('customer_google_oauth_intent') === self::LINK_INTENT;

        try {
            /** @var SocialiteUser $googleUser */
            $googleUser = $this->googleDriver()->user();
        } catch (Throwable) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => $isLinking
                    ? 'تعذر ربط حساب جوجل. حاول مرة أخرى.'
                    : 'تعذر تسجيل الدخول عبر جوجل. حاول مرة أخرى.',
            ]);

            return redirect()->route($isLinking ? 'customer.profile' : 'customer.login');
        }

        if (blank($googleUser->getId())) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'تعذر الحصول على بيانات حساب جوجل.',
            ]);

            return redirect()->route($isLinking ? 'customer.profile' : 'customer.login');
        }

        if ($isLinking) {
            return $this->linkAuthenticatedCustomer($request, $googleUser);
        }

        return $this->loginCustomer($googleUser);
    }

    private function linkAuthenticatedCustomer(Request $request, SocialiteUser $googleUser): RedirectResponse
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');
        $googleEmail = $googleUser->getEmail();

        if (filled($customer->email)) {
            if (blank($googleEmail) || strcasecmp($googleEmail, $customer->email) !== 0) {
                Inertia::flash('toast', [
                    'type' => 'error',
                    'message' => 'يجب أن يطابق بريد جوجل البريد المسجل في حسابك.',
                ]);

                return redirect()->route('customer.profile');
            }
        } elseif (filled($googleEmail)) {
            $emailOwner = Customer::findByEmail($googleEmail);

            if ($emailOwner && $emailOwner->isNot($customer)) {
                Inertia::flash('toast', [
                    'type' => 'error',
                    'message' => 'هذا البريد مرتبط بحساب عميل آخر.',
                ]);

                return redirect()->route('customer.profile');
            }
        }

        $takenByAnother = Customer::query()
            ->where('google_id', $googleUser->getId())
            ->whereKeyNot($customer->getKey())
            ->exists();

        if ($takenByAnother) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'حساب جوجل هذا مرتبط بعميل آخر.',
            ]);

            return redirect()->route('customer.profile');
        }

        if (filled($customer->google_id) && $customer->google_id !== $googleUser->getId()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'هذا الحساب مرتبط بحساب جوجل آخر.',
            ]);

            return redirect()->route('customer.profile');
        }

        $updates = [
            'google_id' => $googleUser->getId(),
        ];

        if (blank($customer->email) && filled($googleEmail)) {
            $updates['email'] = $googleEmail;
        }

        $customer->forceFill($updates)->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم ربط حساب جوجل بنجاح.',
        ]);

        return redirect()->route('customer.profile');
    }

    private function loginCustomer(SocialiteUser $googleUser): RedirectResponse
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->intended(route('storefront.menu'));
        }

        $customer = $this->findOrCreateCustomer($googleUser);

        Auth::guard('customer')->login($customer, remember: true);
        request()->session()->regenerate();

        if (blank($customer->phone) || blank($customer->address) || blank($customer->governorate_id)) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => 'أكمل رقم الهاتف والعنوان والمحافظة لإتمام الطلبات بسهولة.',
            ]);

            return redirect()->route('customer.profile');
        }

        return redirect()->intended(route('storefront.menu'));
    }

    private function googleDriver(): GoogleProvider
    {
        /** @var GoogleProvider $driver */
        $driver = Socialite::driver('google');

        return $driver;
    }

    private function findOrCreateCustomer(SocialiteUser $googleUser): Customer
    {
        $customer = Customer::query()
            ->where('google_id', $googleUser->getId())
            ->first();

        if ($customer) {
            $this->syncGoogleProfile($customer, $googleUser);

            return $customer;
        }

        $email = $googleUser->getEmail();

        if (filled($email)) {
            $customer = Customer::findByEmail($email);

            if ($customer) {
                $customer->forceFill([
                    'google_id' => $googleUser->getId(),
                ])->save();

                $this->syncGoogleProfile($customer, $googleUser);

                return $customer;
            }
        }

        return Customer::query()->create([
            'name' => $googleUser->getName() ?: 'عميل جوجل',
            'email' => $email,
            'google_id' => $googleUser->getId(),
            'password' => Str::password(),
        ]);
    }

    private function syncGoogleProfile(Customer $customer, SocialiteUser $googleUser): void
    {
        $updates = [];

        if (blank($customer->name) && filled($googleUser->getName())) {
            $updates['name'] = $googleUser->getName();
        }

        if (blank($customer->email) && filled($googleUser->getEmail())) {
            $updates['email'] = $googleUser->getEmail();
        }

        if ($updates !== []) {
            $customer->update($updates);
        }
    }
}
