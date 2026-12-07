<?php

namespace App\Http\Requests\Customer;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public const LOCKOUT_SESSION_KEY = 'customer_login_lockout_until';

    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::guard('customer')->attempt(
            $this->only('phone', 'password'),
            $this->boolean('remember'),
        )) {
            RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'phone' => 'رقم الهاتف أو كلمة المرور غير صحيحة.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        $this->session()->forget(self::LOCKOUT_SESSION_KEY);
    }

    /**
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = max(1, RateLimiter::availableIn($this->throttleKey()));

        $this->session()->put(
            self::LOCKOUT_SESSION_KEY,
            now()->addSeconds($seconds)->getTimestamp(),
        );

        throw ValidationException::withMessages([
            'phone' => 'محاولات تسجيل الدخول كثيرة جدًا.',
            'lockout_seconds' => (string) $seconds,
        ])->status(429);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower((string) $this->string('phone')).'|'.$this->ip());
    }

    public static function remainingLockoutSeconds(?int $untilTimestamp): int
    {
        if ($untilTimestamp === null || $untilTimestamp <= 0) {
            return 0;
        }

        return max(0, $untilTimestamp - now()->getTimestamp());
    }
}
