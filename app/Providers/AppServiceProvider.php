<?php

namespace App\Providers;

use App\Auth\CustomerUserProvider;
use App\Enums\Permission;
use App\Models\User;
use App\Services\PaymentGateway;
use App\Services\Payments\FakePaymentGateway;
use App\Services\Payments\UnconfiguredPaymentGateway;
use App\Services\PermissionService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\LoginResponse;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(
            LoginResponse::class,
            \App\Http\Responses\LoginResponse::class,
        );

        $this->app->bind(PaymentGateway::class, function (): PaymentGateway {
            return match ((string) config('payments.driver', 'fake')) {
                'fake' => new FakePaymentGateway,
                default => new UnconfiguredPaymentGateway,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureProxiedUrls();
        $this->registerPermissionGates();
        $this->registerCustomerUserProvider();
    }

    /**
     * Generate URLs from APP_URL when served through a proxy (Cloudflare Worker to origin over HTTP).
     */
    protected function configureProxiedUrls(): void
    {
        if (! app()->isProduction()) {
            return;
        }

        $appUrl = (string) config('app.url');
        $scheme = parse_url($appUrl, PHP_URL_SCHEME);

        $appHost = parse_url($appUrl, PHP_URL_HOST);

        if ($appUrl === '' || ! is_string($scheme) || ! is_string($appHost)) {
            return;
        }

        $requestHost = request()->getHost();

        if ($this->hostIsLocal($requestHost) || strcasecmp($requestHost, $appHost) === 0) {
            return;
        }

        URL::forceRootUrl($appUrl);
        URL::forceScheme($scheme);
    }

    protected function hostIsLocal(string $host): bool
    {
        return in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true);
    }

    protected function registerCustomerUserProvider(): void
    {
        Auth::provider('customer-eloquent', function (Application $app, array $config): CustomerUserProvider {
            return new CustomerUserProvider($app->make(Hasher::class), $config['model']);
        });
    }

    protected function registerPermissionGates(): void
    {
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, function (User $user) use ($permission): bool {
                return app(PermissionService::class)->userHas($user, $permission);
            });
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Schema::defaultStringLength(191);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
