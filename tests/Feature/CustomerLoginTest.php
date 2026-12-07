<?php

use App\Models\Customer;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

test('customer login page is shown to guests', function () {
    $this->get(route('customer.login'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('Customer/Login'));
});

test('staff login page is available for admin dashboard access', function () {
    $this->get(route('login'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('auth/Login'));
});

test('customer login sends staff to the admin login on the same site', function () {
    $page = file_get_contents(resource_path('js/pages/Customer/Login.vue'));
    $staffLogin = file_get_contents(resource_path('js/routes/index.ts'));
    $staffForm = file_get_contents(resource_path('js/routes/login/index.ts'));

    expect($page)->toContain('staffLogin.url()');
    expect($staffLogin)->toContain("url: '/login'");
    expect($staffForm)->toContain("url: '/login'");
});

test('document titles use the shop name instead of laravel', function () {
    $this->get(route('login'))
        ->assertSuccessful()
        ->assertSee('عم مدبولي</title>', false)
        ->assertDontSee('Laravel</title>', false);

    $this->get(route('customer.login'))
        ->assertSuccessful()
        ->assertSee('عم مدبولي</title>', false)
        ->assertDontSee('Laravel</title>', false);

    expect(config('app.name'))->toBe('عم مدبولي');
});

test('customer login page does not expose demo credentials', function () {
    $source = file_get_contents(resource_path('js/pages/Customer/Login.vue'));

    expect($source)
        ->not->toContain('حساب للتجربة السريعة')
        ->not->toContain('01012345678 / password');
});

test('customer login redirects to the cart when no intended page exists', function () {
    $customer = Customer::factory()->create([
        'phone' => '01012345678',
        'password' => 'password123',
    ]);

    $this->post(route('customer.login.store'), [
        'phone' => '01012345678',
        'password' => 'password123',
    ])->assertRedirect(route('cart.show'));

    $this->assertAuthenticatedAs($customer, 'customer');
});

test('customer login rejects invalid credentials without locking out immediately', function () {
    Customer::factory()->create([
        'phone' => '01033334444',
        'password' => 'password123',
    ]);

    $this->post(route('customer.login.store'), [
        'phone' => '01033334444',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors([
        'phone' => 'رقم الهاتف أو كلمة المرور غير صحيحة.',
    ]);

    $this->assertGuest('customer');
});

test('customer login locks out after five failed attempts', function () {
    Customer::factory()->create([
        'phone' => '01044445555',
        'password' => 'password123',
    ]);

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('customer.login.store'), [
            'phone' => '01044445555',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors([
            'phone' => 'رقم الهاتف أو كلمة المرور غير صحيحة.',
        ]);
    }

    $this->assertGuest('customer');

    $response = $this->post(route('customer.login.store'), [
        'phone' => '01044445555',
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrors(['phone', 'lockout_seconds']);

    expect(session('errors')->get('phone')[0])->toBe('محاولات تسجيل الدخول كثيرة جدًا.');
    expect((int) session('errors')->get('lockout_seconds')[0])->toBeGreaterThan(0);
    expect(session('customer_login_lockout_until'))->toBeGreaterThan(now()->getTimestamp());

    $this->assertGuest('customer');
});

test('customer login lockout still blocks a correct password until the cooldown ends', function () {
    Customer::factory()->create([
        'phone' => '01055556666',
        'password' => 'password123',
    ]);

    $throttleKey = Str::transliterate(Str::lower('01055556666').'|127.0.0.1');
    RateLimiter::hit($throttleKey, 60);
    RateLimiter::hit($throttleKey, 60);
    RateLimiter::hit($throttleKey, 60);
    RateLimiter::hit($throttleKey, 60);
    RateLimiter::hit($throttleKey, 60);

    $this->post(route('customer.login.store'), [
        'phone' => '01055556666',
        'password' => 'password123',
    ])->assertSessionHasErrors(['phone', 'lockout_seconds']);

    expect(session('errors')->get('phone')[0])->toBe('محاولات تسجيل الدخول كثيرة جدًا.');
    expect((int) session('errors')->get('lockout_seconds')[0])->toBeGreaterThan(0);

    $this->assertGuest('customer');
});

test('customer login page receives remaining lockout seconds for a live countdown', function () {
    $this->withSession([
        'customer_login_lockout_until' => now()->addSeconds(42)->getTimestamp(),
    ])->get(route('customer.login'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Customer/Login')
            ->where('lockout_seconds', 42));

    $page = file_get_contents(resource_path('js/pages/Customer/Login.vue'));

    expect($page)
        ->toContain('lockoutCountdownMessage')
        ->toContain('حاول مرة أخرى بعد')
        ->toContain('startLockoutCountdown')
        ->toContain('onLoginError');
});

test('successful customer login clears failed attempt lockout', function () {
    $customer = Customer::factory()->create([
        'phone' => '01066667777',
        'password' => 'password123',
    ]);

    for ($attempt = 0; $attempt < 4; $attempt++) {
        $this->post(route('customer.login.store'), [
            'phone' => '01066667777',
            'password' => 'wrong-password',
        ]);
    }

    $this->post(route('customer.login.store'), [
        'phone' => '01066667777',
        'password' => 'password123',
    ])->assertRedirect(route('cart.show'));

    $this->assertAuthenticatedAs($customer, 'customer');

    $this->post(route('customer.logout'));
    $this->assertGuest('customer');

    $this->post(route('customer.login.store'), [
        'phone' => '01066667777',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors([
        'phone' => 'رقم الهاتف أو كلمة المرور غير صحيحة.',
    ]);
});

test('customer login page lets guests type a phone number and reveal the password', function () {
    $page = file_get_contents(resource_path('js/pages/Customer/Login.vue'));
    $input = file_get_contents(resource_path('js/components/storefront/RevealPasswordInput.vue'));

    expect($page)
        ->toContain('RevealPasswordInput')
        ->toContain('v-model="phone"')
        ->toContain('type="tel"')
        ->toContain('تذكر بياناتي')
        ->toContain('customer_login_remembered')
        ->toContain('persistRememberedCredentials');

    expect($input)
        ->toContain('إظهار كلمة المرور')
        ->toContain('إخفاء كلمة المرور');
});

test('checkout payment toggles keep a stable layout without the primary button brown shadow jump', function () {
    $css = file_get_contents(resource_path('css/design/pages.css'));
    $main = file_get_contents(resource_path('css/design/main.css'));
    $checkout = file_get_contents(resource_path('js/pages/Storefront/Checkout.vue'));

    expect($css)
        ->toContain('.checkout-pay-option')
        ->toContain('.checkout-pay-grid')
        ->toContain('.checkout-confirm-bar')
        ->toContain('.checkout-confirm-btn')
        ->toContain('.checkout-copy-btn')
        ->toContain('.checkout-payment-slot')
        ->toContain('padding-inline: 16px')
        ->toContain('minmax(0, 1fr)')
        ->toContain('.checkout-payment-details')
        ->toContain('max-width: 1080px');

    expect($main)
        ->toContain('scrollbar-gutter: stable both-edges')
        ->toContain('overflow-x: visible');

    expect($checkout)
        ->toContain('section--checkout')
        ->toContain('checkout-confirm-bar')
        ->toContain('checkout-confirm-btn')
        ->toContain('Teleport')
        ->toContain('checkout-payment-details')
        ->toContain('checkout-payment-slot')
        ->toContain('checkout-copy-btn')
        ->toContain('تم النسخ')
        ->toContain('checkout-pay-option')
        ->toContain('checkout-main');
});

test('customer login returns to the intended page when one exists', function () {
    $customer = Customer::factory()->create([
        'phone' => '01022223333',
        'password' => 'password123',
    ]);

    $this->get(route('customer.profile'))
        ->assertRedirect(route('customer.login'));

    $this->post(route('customer.login.store'), [
        'phone' => '01022223333',
        'password' => 'password123',
    ])->assertRedirect(route('customer.profile'));

    $this->assertAuthenticatedAs($customer, 'customer');
});

test('customer login page invites guests to register with a dedicated call to action', function () {
    $source = file_get_contents(resource_path('js/pages/Customer/Login.vue'));

    expect($source)
        ->toContain('ليس لديك حساب بعد؟')
        ->toContain('إنشاء حساب جديد بسرعة')
        ->toContain('href="/customer/register"');
});

test('customer auth pages keep the bottom nav and leave space so the form is not covered', function () {
    $login = file_get_contents(resource_path('js/pages/Customer/Login.vue'));
    $register = file_get_contents(resource_path('js/pages/Customer/Register.vue'));
    $layout = file_get_contents(resource_path('js/layouts/StorefrontLayout.vue'));

    expect($login)
        ->toContain('max-w-md')
        ->toContain('pb-24')
        ->not->toContain('min-h-[70vh]');

    expect($register)
        ->toContain('max-w-md')
        ->toContain('pb-24')
        ->not->toContain('min-h-[70vh]');

    expect($layout)
        ->toContain('site-header')
        ->toContain('mobile-drawer')
        ->toContain('storefront-theme')
        ->not->toContain('isCustomerAuthPage')
        ->not->toContain('v-if="!isCustomerAuthPage"');
});

test('customer register page lets guests reveal passwords and see strength and match feedback', function () {
    $this->get(route('customer.register'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Customer/Register')
            ->has('governorates'));

    $page = file_get_contents(resource_path('js/pages/Customer/Register.vue'));
    $input = file_get_contents(resource_path('js/components/storefront/RevealPasswordInput.vue'));
    $strength = file_get_contents(resource_path('js/lib/passwordStrength.ts'));

    expect($page)
        ->toContain('RevealPasswordInput')
        ->toContain('evaluatePasswordStrength')
        ->toContain('كلمتا المرور متطابقتان')
        ->toContain('كلمتا المرور غير متطابقتين');

    expect($input)
        ->toContain('إظهار كلمة المرور')
        ->toContain('إخفاء كلمة المرور');

    expect($strength)
        ->toContain('كلمة المرور ضعيفة')
        ->toContain('كلمة المرور متوسطة')
        ->toContain('كلمة المرور قوية')
        ->toContain('كلمة المرور قوية جداً');
});

test('staff login page does not expose demo credentials', function () {
    $source = file_get_contents(resource_path('js/pages/auth/Login.vue'));

    expect($source)
        ->not->toContain('حسابات تجريبية')
        ->not->toContain('callcenter@madbouli.com')
        ->not->toContain('cashier.nasr@madbouli.com')
        ->not->toContain('كلمة المرور: password');
});
