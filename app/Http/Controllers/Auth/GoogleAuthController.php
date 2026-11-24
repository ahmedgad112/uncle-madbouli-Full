<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Fortify\Features;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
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
            ->redirectUrl($this->redirectUri())
            ->redirect();
    }

    public function link(Request $request): RedirectResponse|SymfonyRedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (filled($user->google_id)) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => 'حساب جوجل مرتبط بالفعل.',
            ]);

            return redirect()->route('profile.edit');
        }

        $request->session()->put('google_oauth_intent', self::LINK_INTENT);

        return $this->redirect();
    }

    public function unlink(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (blank($user->google_id)) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => 'لا يوجد حساب جوجل مرتبط.',
            ]);

            return redirect()->route('profile.edit');
        }

        $user->forceFill([
            'google_id' => null,
        ])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم فك ربط حساب جوجل.',
        ]);

        return redirect()->route('profile.edit');
    }

    public function callback(Request $request): RedirectResponse
    {
        $isLinking = $request->user() !== null
            && $request->session()->pull('google_oauth_intent') === self::LINK_INTENT;

        try {
            /** @var SocialiteUser $googleUser */
            $googleUser = $this->googleDriver()
                ->redirectUrl($this->redirectUri())
                ->user();
        } catch (Throwable) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => $isLinking
                    ? 'تعذر ربط حساب جوجل. حاول مرة أخرى.'
                    : 'تعذر تسجيل الدخول عبر جوجل. حاول مرة أخرى.',
            ]);

            return redirect()->route($isLinking ? 'profile.edit' : 'login');
        }

        if (blank($googleUser->getId())) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'تعذر الحصول على بيانات حساب جوجل.',
            ]);

            return redirect()->route($isLinking ? 'profile.edit' : 'login');
        }

        if ($isLinking) {
            return $this->linkAuthenticatedUser($request, $googleUser);
        }

        return $this->loginStaffUser($googleUser);
    }

    private function linkAuthenticatedUser(Request $request, SocialiteUser $googleUser): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $googleEmail = $googleUser->getEmail();

        if (blank($googleEmail) || strcasecmp($googleEmail, $user->email) !== 0) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'يجب أن يطابق بريد جوجل بريد حساب الموظف.',
            ]);

            return redirect()->route('profile.edit');
        }

        $takenByAnother = User::query()
            ->where('google_id', $googleUser->getId())
            ->whereKeyNot($user->getKey())
            ->exists();

        if ($takenByAnother) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'حساب جوجل هذا مرتبط بموظف آخر.',
            ]);

            return redirect()->route('profile.edit');
        }

        if (filled($user->google_id) && $user->google_id !== $googleUser->getId()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'هذا الحساب مرتبط بحساب جوجل آخر.',
            ]);

            return redirect()->route('profile.edit');
        }

        $user->forceFill([
            'google_id' => $googleUser->getId(),
        ])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم ربط حساب جوجل بنجاح.',
        ]);

        return redirect()->route('profile.edit');
    }

    private function loginStaffUser(SocialiteUser $googleUser): RedirectResponse
    {
        $authenticated = Auth::user();

        if ($authenticated instanceof User) {
            return redirect()->intended(route($authenticated->dashboardRoute()));
        }

        $user = $this->findStaffUser($googleUser);

        if ($user === null) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'لا يوجد حساب موظف مرتبط بهذا البريد. تواصل مع المسؤول.',
            ]);

            return redirect()->route('login');
        }

        if (filled($user->google_id) && $user->google_id !== $googleUser->getId()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'هذا الحساب مرتبط بحساب جوجل آخر.',
            ]);

            return redirect()->route('login');
        }

        if (blank($user->google_id)) {
            $user->forceFill([
                'google_id' => $googleUser->getId(),
            ])->save();
        }

        if (
            Features::enabled(Features::twoFactorAuthentication())
            && $user->hasEnabledTwoFactorAuthentication()
        ) {
            request()->session()->put([
                'login.id' => $user->getKey(),
                'login.remember' => true,
            ]);

            TwoFactorAuthenticationChallenged::dispatch($user);

            return redirect()->route('two-factor.login');
        }

        Auth::guard(config('fortify.guard'))->login($user, remember: true);
        request()->session()->regenerate();

        return redirect()->intended(route($user->dashboardRoute()));
    }

    private function googleDriver(): AbstractProvider
    {
        /** @var AbstractProvider $driver */
        $driver = Socialite::driver('google');

        return $driver;
    }

    private function redirectUri(): string
    {
        $configured = (string) config('services.google.staff_redirect');

        return str_starts_with($configured, 'http')
            ? $configured
            : url($configured);
    }

    private function findStaffUser(SocialiteUser $googleUser): ?User
    {
        $user = User::query()
            ->where('google_id', $googleUser->getId())
            ->first();

        if ($user !== null) {
            return $user;
        }

        $email = $googleUser->getEmail();

        if (blank($email)) {
            return null;
        }

        return User::query()
            ->where('email', $email)
            ->first();
    }
}
