<?php

use App\Models\Customer;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as SocialiteUser;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticated;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;

function fakeGoogleUser(
    string $id = 'google-user-123',
    string $name = 'أحمد جوجل',
    string $email = 'ahmed.google@example.com',
): SocialiteUser {
    $user = new SocialiteUser;
    $user->id = $id;
    $user->name = $name;
    $user->email = $email;
    $user->avatar = 'https://example.com/avatar.jpg';
    $user->user = [
        'id' => $id,
        'name' => $name,
        'email' => $email,
    ];

    return $user;
}

function mockGoogleSocialite(?SocialiteUserContract $user = null, bool $shouldFail = false): void
{
    $driver = Mockery::mock(GoogleProvider::class);
    $driver->shouldIgnoreMissing();

    if ($shouldFail) {
        $driver->expects('user')->andThrow(new RuntimeException('OAuth failed'));
    } else {
        $driver->allows('user')->andReturn($user ?? fakeGoogleUser());
    }

    $driver->allows('scopes')->andReturnSelf();
    $driver->allows('redirect')
        ->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));

    Socialite::shouldReceive('driver')
        ->with('google')
        ->andReturn($driver);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function createCustomer(array $attributes = []): Customer
{
    return Customer::factory()->create($attributes);
}

test('guest can redirect to google oauth', function () {
    mockGoogleSocialite();

    get(route('customer.auth.google'))
        ->assertRedirect('https://accounts.google.com/o/oauth2/auth');
});

test('google callback creates a new customer and logs them in', function () {
    mockGoogleSocialite(fakeGoogleUser());

    get(route('customer.auth.google.callback'))
        ->assertRedirect(route('customer.profile'));

    assertAuthenticated('customer');

    $created = Customer::query()->where('google_id', 'google-user-123')->firstOrFail();

    expect($created->email)->toBe('ahmed.google@example.com')
        ->and($created->name)->toBe('أحمد جوجل')
        ->and($created->phone)->toBeNull();
});

test('google callback logs in an existing customer by google id', function () {
    $customer = createCustomer([
        'google_id' => 'google-user-123',
        'email' => 'existing@example.com',
        'phone' => '01011112222',
        'address' => 'القاهرة، المعادي',
        'name' => 'عميل قديم',
    ]);

    mockGoogleSocialite(fakeGoogleUser(
        id: 'google-user-123',
        name: 'اسم جديد من جوجل',
        email: 'existing@example.com',
    ));

    get(route('customer.auth.google.callback'))
        ->assertRedirect(route('storefront.menu'));

    assertAuthenticatedAs($customer, 'customer');
    expect(Customer::query()->where('google_id', 'google-user-123')->get())->toHaveCount(1);
});

test('google callback links google id to existing customer by email', function () {
    $customer = createCustomer([
        'email' => 'link.me@example.com',
        'phone' => '01033334444',
        'address' => 'الجيزة، الدقي',
        'google_id' => null,
    ]);

    mockGoogleSocialite(fakeGoogleUser(
        id: 'google-link-999',
        email: 'link.me@example.com',
    ));

    get(route('customer.auth.google.callback'))
        ->assertRedirect(route('storefront.menu'));

    assertAuthenticatedAs($customer, 'customer');
    expect($customer->fresh()->google_id)->toBe('google-link-999');
});

test('google callback redirects to login when oauth fails', function () {
    mockGoogleSocialite(shouldFail: true);

    get(route('customer.auth.google.callback'))
        ->assertRedirect(route('customer.login'))
        ->assertInertiaFlash('toast', [
            'type' => 'error',
            'message' => 'تعذر تسجيل الدخول عبر جوجل. حاول مرة أخرى.',
        ]);

    assertGuest('customer');
});

test('authenticated customer can start google account linking', function () {
    $customer = createCustomer([
        'email' => 'customer@example.com',
        'google_id' => null,
    ]);

    mockGoogleSocialite();

    actingAs($customer, 'customer')
        ->get(route('customer.auth.google.link'))
        ->assertRedirect('https://accounts.google.com/o/oauth2/auth')
        ->assertSessionHas('customer_google_oauth_intent', 'link');
});

test('customer already linked to google is redirected from link route', function () {
    $customer = createCustomer([
        'email' => 'customer@example.com',
        'google_id' => 'already-linked',
    ]);

    actingAs($customer, 'customer')
        ->get(route('customer.auth.google.link'))
        ->assertRedirect(route('customer.profile'))
        ->assertInertiaFlash('toast', [
            'type' => 'info',
            'message' => 'حساب جوجل مرتبط بالفعل.',
        ]);
});

test('authenticated customer can link google account from profile callback', function () {
    $customer = createCustomer([
        'email' => 'customer@example.com',
        'phone' => '01011112222',
        'address' => 'القاهرة',
        'google_id' => null,
    ]);

    mockGoogleSocialite(fakeGoogleUser(
        id: 'profile-link-google',
        email: 'customer@example.com',
    ));

    actingAs($customer, 'customer')
        ->withSession(['customer_google_oauth_intent' => 'link'])
        ->get(route('customer.auth.google.callback'))
        ->assertRedirect(route('customer.profile'));

    expect($customer->fresh()->google_id)->toBe('profile-link-google');
});

test('google link requires matching email when customer already has an email', function () {
    $customer = createCustomer([
        'email' => 'customer@example.com',
        'google_id' => null,
    ]);

    mockGoogleSocialite(fakeGoogleUser(
        id: 'other-google',
        email: 'other@example.com',
    ));

    actingAs($customer, 'customer')
        ->withSession(['customer_google_oauth_intent' => 'link'])
        ->get(route('customer.auth.google.callback'))
        ->assertRedirect(route('customer.profile'))
        ->assertInertiaFlash('toast', [
            'type' => 'error',
            'message' => 'يجب أن يطابق بريد جوجل البريد المسجل في حسابك.',
        ]);

    expect($customer->fresh()->google_id)->toBeNull();
});

test('google link fills email when customer has none', function () {
    $customer = createCustomer([
        'email' => null,
        'google_id' => null,
    ]);

    mockGoogleSocialite(fakeGoogleUser(
        id: 'new-google-email',
        email: 'from.google@example.com',
    ));

    actingAs($customer, 'customer')
        ->withSession(['customer_google_oauth_intent' => 'link'])
        ->get(route('customer.auth.google.callback'))
        ->assertRedirect(route('customer.profile'));

    $customer->refresh();

    expect($customer->google_id)->toBe('new-google-email')
        ->and($customer->email)->toBe('from.google@example.com');
});

test('google link rejects google id already used by another customer', function () {
    createCustomer([
        'email' => 'other@example.com',
        'google_id' => 'taken-google-id',
    ]);

    $customer = createCustomer([
        'email' => 'customer@example.com',
        'google_id' => null,
    ]);

    mockGoogleSocialite(fakeGoogleUser(
        id: 'taken-google-id',
        email: 'customer@example.com',
    ));

    actingAs($customer, 'customer')
        ->withSession(['customer_google_oauth_intent' => 'link'])
        ->get(route('customer.auth.google.callback'))
        ->assertRedirect(route('customer.profile'));

    expect($customer->fresh()->google_id)->toBeNull();
});

test('google link rejects email already used by another customer', function () {
    createCustomer([
        'email' => 'taken@example.com',
        'google_id' => null,
    ]);

    $customer = createCustomer([
        'email' => null,
        'google_id' => null,
    ]);

    mockGoogleSocialite(fakeGoogleUser(
        id: 'fresh-google-id',
        email: 'taken@example.com',
    ));

    actingAs($customer, 'customer')
        ->withSession(['customer_google_oauth_intent' => 'link'])
        ->get(route('customer.auth.google.callback'))
        ->assertRedirect(route('customer.profile'));

    expect($customer->fresh()->google_id)->toBeNull()
        ->and($customer->fresh()->email)->toBeNull();
});

test('authenticated customer can unlink google account', function () {
    $customer = createCustomer([
        'phone' => '01099998888',
        'google_id' => 'linked-google',
    ]);

    actingAs($customer, 'customer')
        ->from(route('customer.profile'))
        ->post(route('customer.auth.google.unlink'))
        ->assertRedirect(route('customer.profile'))
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'تم فك ربط حساب جوجل.',
        ]);

    expect($customer->fresh()->google_id)->toBeNull();
});

test('customer without a phone cannot unlink google account', function () {
    $customer = createCustomer([
        'phone' => null,
        'google_id' => 'google-only',
    ]);

    actingAs($customer, 'customer')
        ->from(route('customer.profile'))
        ->post(route('customer.auth.google.unlink'))
        ->assertRedirect(route('customer.profile'))
        ->assertInertiaFlash('toast', [
            'type' => 'error',
            'message' => 'أضف رقم هاتف إلى حسابك قبل فك ربط جوجل حتى تتمكن من تسجيل الدخول.',
        ]);

    expect($customer->fresh()->google_id)->toBe('google-only');
});

test('guest cannot access customer google link route', function () {
    get(route('customer.auth.google.link'))
        ->assertRedirect(route('customer.login'));
});

test('profile includes google link status', function () {
    $customer = createCustomer([
        'google_id' => 'linked-google',
    ]);

    actingAs($customer, 'customer')
        ->get(route('customer.profile'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Customer/Profile')
            ->where('customer.google_id', 'linked-google'));
});
