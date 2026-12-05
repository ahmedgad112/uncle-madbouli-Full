<?php

use App\Enums\UserRole;
use App\Models\DeliveryApiToken;
use App\Models\User;

beforeEach(function () {
    config(['services.desktop.token' => 'test-desktop-token']);
});

function upsertDesktopDriver(int $driverId, array $payload)
{
    return test()->withToken('test-desktop-token')
        ->putJson(route('api.desktop.drivers.upsert', $driverId), $payload);
}

test('desktop sync rejects requests without the desktop token', function () {
    $this->putJson(route('api.desktop.drivers.upsert', 1), [
        'name' => 'Driver',
        'username' => 'driver_one',
        'password' => 'Driver1234',
        'is_active' => true,
    ])->assertUnauthorized();
});

test('desktop-created driver becomes a delivery account that can log in right away', function () {
    upsertDesktopDriver(7, [
        'name' => 'Ahmed Driver',
        'phone' => '01000000000',
        'username' => 'Driver_One',
        'password' => 'Driver1234',
        'is_active' => true,
    ])->assertOk()->assertJsonPath('user.username', 'driver_one');

    $user = User::query()->where('desktop_driver_id', 7)->firstOrFail();

    expect($user->role)->toBe(UserRole::Delivery->value)
        ->and($user->email)->toBeNull()
        ->and($user->is_active)->toBeTrue()
        ->and(password_verify('Driver1234', $user->password))->toBeTrue();

    $this->postJson(route('api.delivery.login'), ['login' => 'driver_one', 'password' => 'Driver1234'])
        ->assertOk()
        ->assertJsonPath('user.id', $user->id);
});

test('desktop driver username may look like an email (letters numbers dots underscores dashes and @)', function () {
    upsertDesktopDriver(31, [
        'name' => 'Gmail Driver',
        'phone' => '01011112222',
        'username' => 'Pilot.Name_1@gmail.com',
        'password' => 'Driver1234',
        'is_active' => true,
    ])->assertOk()->assertJsonPath('user.username', 'pilot.name_1@gmail.com');

    $this->postJson(route('api.delivery.login'), [
        'login' => 'pilot.name_1@gmail.com',
        'password' => 'Driver1234',
    ])->assertOk();
});

test('desktop sync saves the driver phone number', function () {
    upsertDesktopDriver(7, [
        'name' => 'Ahmed Driver',
        'phone' => '01012345678',
        'username' => 'driver_one',
        'password' => 'Driver1234',
        'is_active' => true,
    ])->assertOk()->assertJsonPath('user.phone', '01012345678');

    expect(User::query()->where('desktop_driver_id', 7)->firstOrFail()->phone)->toBe('01012345678');
});

test('desktop sync does not erase a saved phone number when the desktop sends an empty one', function () {
    upsertDesktopDriver(7, [
        'name' => 'Ahmed Driver',
        'phone' => '01012345678',
        'username' => 'driver_one',
        'password' => 'Driver1234',
        'is_active' => true,
    ])->assertOk();

    upsertDesktopDriver(7, [
        'name' => 'Ahmed Driver',
        'phone' => '',
        'username' => 'driver_one',
        'password' => null,
        'is_active' => true,
    ])->assertOk();

    expect(User::query()->where('desktop_driver_id', 7)->firstOrFail()->phone)->toBe('01012345678');
});

test('desktop sync updates the same account instead of creating a duplicate', function () {
    upsertDesktopDriver(7, ['name' => 'Old Name', 'username' => 'driver_one', 'password' => 'Driver1234', 'is_active' => true])
        ->assertOk();
    $original = User::query()->where('desktop_driver_id', 7)->firstOrFail();

    upsertDesktopDriver(7, ['name' => 'New Name', 'username' => 'driver_two', 'password' => null, 'is_active' => true])
        ->assertOk();

    expect(User::query()->where('desktop_driver_id', 7)->count())->toBe(1);

    $original->refresh();
    expect($original->name)->toBe('New Name')
        ->and($original->username)->toBe('driver_two')
        ->and(password_verify('Driver1234', $original->password))->toBeTrue();
});

test('several delivery accounts can share the same name, only usernames must be unique', function () {
    upsertDesktopDriver(21, ['name' => 'Ahmed', 'username' => 'ahmed_one', 'password' => 'Driver1234', 'is_active' => true])
        ->assertOk();
    upsertDesktopDriver(22, ['name' => 'Ahmed', 'username' => 'ahmed_two', 'password' => 'Driver1234', 'is_active' => true])
        ->assertOk();
    upsertDesktopDriver(23, ['name' => 'Ahmed', 'username' => 'ahmed_three', 'password' => 'Driver1234', 'is_active' => true])
        ->assertOk();

    expect(User::query()->where('name', 'Ahmed')->where('role', UserRole::Delivery->value)->count())->toBe(3);

    upsertDesktopDriver(24, ['name' => 'Ahmed', 'username' => 'ahmed_one', 'password' => 'Driver1234', 'is_active' => true])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('username');
});

test('a new desktop driver without a password gets a simple default password', function () {
    $response = upsertDesktopDriver(9, ['name' => 'Driver', 'phone' => '01012345678', 'username' => 'driver_nine', 'password' => null, 'is_active' => true])
        ->assertOk();

    $generated = $response->json('generated_password');

    expect($generated)->toMatch('/^mad\d{5}$/');

    $user = User::query()->where('desktop_driver_id', 9)->firstOrFail();
    expect(password_verify($generated, $user->password))->toBeTrue();

    $this->postJson(route('api.delivery.login'), ['login' => 'driver_nine', 'password' => $generated])
        ->assertOk();
});

test('the default password meets the site password rules even without a phone number', function () {
    $response = upsertDesktopDriver(10, ['name' => 'Driver', 'username' => 'ali', 'password' => null, 'is_active' => true])
        ->assertOk();

    $generated = $response->json('generated_password');

    expect(strlen($generated))->toBeGreaterThanOrEqual(8)
        ->and($generated)->toMatch('/[A-Za-z]/')
        ->and($generated)->toMatch('/\d/');
});
test('a typed password is used as is and no default password is returned', function () {
    upsertDesktopDriver(13, ['name' => 'Driver', 'phone' => '01012345678', 'username' => 'driver_thirteen', 'password' => 'Driver1234', 'is_active' => true])
        ->assertOk()
        ->assertJsonPath('generated_password', null);

    $user = User::query()->where('desktop_driver_id', 13)->firstOrFail();
    expect(password_verify('Driver1234', $user->password))->toBeTrue();
});

test('a typed password must still meet the rules', function (string $password) {
    upsertDesktopDriver(14, ['name' => 'Driver', 'username' => 'driver_fourteen', 'password' => $password, 'is_active' => true])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');

    expect(User::query()->where('desktop_driver_id', 14)->exists())->toBeFalse();
})->with(['too short' => 'ab12', 'letters only' => 'abcdefgh', 'numbers only' => '12345678']);

test('updating an existing desktop driver without a password keeps his password and returns no default', function () {
    upsertDesktopDriver(15, ['name' => 'Driver', 'username' => 'driver_fifteen', 'password' => 'Driver1234', 'is_active' => true])->assertOk();

    upsertDesktopDriver(15, ['name' => 'Driver Renamed', 'username' => 'driver_fifteen', 'password' => null, 'is_active' => true])
        ->assertOk()
        ->assertJsonPath('generated_password', null);

    $user = User::query()->where('desktop_driver_id', 15)->firstOrFail();
    expect($user->name)->toBe('Driver Renamed')
        ->and(password_verify('Driver1234', $user->password))->toBeTrue();
});
test('desktop sync rejects a username that is already taken by another account', function () {
    User::factory()->delivery()->create(['username' => 'taken_name']);

    upsertDesktopDriver(11, ['name' => 'Driver', 'username' => 'taken_name', 'password' => 'Driver1234', 'is_active' => true])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('username');
});

test('deactivating a desktop driver revokes the app tokens he already has', function () {
    upsertDesktopDriver(7, ['name' => 'Driver', 'username' => 'driver_one', 'password' => 'Driver1234', 'is_active' => true])
        ->assertOk();

    $token = $this->postJson(route('api.delivery.login'), ['login' => 'driver_one', 'password' => 'Driver1234'])
        ->json('token');

    upsertDesktopDriver(7, ['name' => 'Driver', 'username' => 'driver_one', 'password' => null, 'is_active' => false])
        ->assertOk();

    expect(DeliveryApiToken::query()->count())->toBe(0);
    $this->getJson(route('api.delivery.orders.index'), ['Authorization' => "Bearer {$token}"])
        ->assertUnauthorized();
});

test('desktop-created driver appears on the staff page', function () {
    $admin = User::factory()->admin()->create();
    upsertDesktopDriver(7, ['name' => 'Ahmed Driver', 'username' => 'driver_one', 'password' => 'Driver1234', 'is_active' => true])
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Users/Index')
            ->where('users', fn ($users) => collect($users)->contains(
                fn ($user) => $user['username'] === 'driver_one' && $user['desktop_driver_id'] === 7,
            )));
});
