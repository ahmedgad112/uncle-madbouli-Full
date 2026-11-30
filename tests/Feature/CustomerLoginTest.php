<?php

use App\Models\Customer;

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

test('customer login redirects to the menu', function () {
    $customer = Customer::factory()->create([
        'phone' => '01012345678',
        'password' => 'password123',
    ]);

    $this->post(route('customer.login.store'), [
        'phone' => '01012345678',
        'password' => 'password123',
    ])->assertRedirect(route('storefront.menu'));

    $this->assertAuthenticatedAs($customer, 'customer');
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
