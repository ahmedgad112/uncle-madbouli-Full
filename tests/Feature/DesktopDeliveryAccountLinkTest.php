<?php

use App\Enums\UserRole;
use App\Models\User;

beforeEach(function () {
    config(['services.desktop.token' => 'test-desktop-token']);
});

test('desktop lists active website delivery accounts that are not linked yet', function () {
    $webAccount = User::factory()->delivery()->create([
        'name' => 'Web Driver',
        'username' => null,
        'email' => 'web.driver@madbouli.test',
        'phone' => '01012345678',
    ]);
    User::factory()->delivery()->create(['is_active' => false, 'username' => 'inactive_driver']);
    User::factory()->delivery()->create(['username' => 'already_linked', 'desktop_driver_id' => 5]);
    User::factory()->create(['role' => UserRole::Cashier->value]);

    $this->withToken('test-desktop-token')
        ->getJson(route('api.desktop.delivery-accounts.index'))
        ->assertOk()
        ->assertJsonCount(1, 'accounts')
        ->assertJsonPath('accounts.0.id', $webAccount->id)
        ->assertJsonPath('accounts.0.name', 'Web Driver')
        ->assertJsonPath('accounts.0.login', 'web.driver@madbouli.test')
        ->assertJsonPath('accounts.0.phone', '01012345678');
});

test('desktop receives a null phone for old accounts that have none', function () {
    User::factory()->delivery()->create(['username' => null, 'email' => 'old.driver@madbouli.test', 'phone' => null]);

    $this->withToken('test-desktop-token')
        ->getJson(route('api.desktop.delivery-accounts.index'))
        ->assertOk()
        ->assertJsonCount(1, 'accounts')
        ->assertJsonPath('accounts.0.phone', null);
});

test('desktop links a website delivery account to its driver', function () {
    $webAccount = User::factory()->delivery()->create(['username' => null, 'email' => 'web.driver@madbouli.test']);

    $this->withToken('test-desktop-token')
        ->putJson(route('api.desktop.delivery-accounts.link', $webAccount->id), ['driver_id' => 12])
        ->assertOk()
        ->assertJsonPath('user.desktop_driver_id', 12);

    expect($webAccount->fresh()->desktop_driver_id)->toBe(12);

    $this->withToken('test-desktop-token')
        ->getJson(route('api.desktop.delivery-accounts.index'))
        ->assertOk()
        ->assertJsonCount(0, 'accounts');
});

test('desktop cannot link an account to a driver that already belongs to another account', function () {
    User::factory()->delivery()->create(['username' => 'first_driver', 'desktop_driver_id' => 12]);
    $webAccount = User::factory()->delivery()->create(['username' => null, 'email' => 'web.driver@madbouli.test']);

    $this->withToken('test-desktop-token')
        ->putJson(route('api.desktop.delivery-accounts.link', $webAccount->id), ['driver_id' => 12])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('driver_id');

    expect($webAccount->fresh()->desktop_driver_id)->toBeNull();
});

test('desktop cannot link a staff member who is not a delivery account', function () {
    $cashier = User::factory()->create(['role' => UserRole::Cashier->value]);

    $this->withToken('test-desktop-token')
        ->putJson(route('api.desktop.delivery-accounts.link', $cashier->id), ['driver_id' => 3])
        ->assertNotFound();
});

test('desktop sync keeps the email login of a website account when the desktop sends it back', function () {
    $webAccount = User::factory()->delivery()->create([
        'name' => 'Web Driver',
        'username' => null,
        'email' => 'web.driver@madbouli.test',
        'desktop_driver_id' => 9,
    ]);

    $this->withToken('test-desktop-token')
        ->putJson(route('api.desktop.drivers.upsert', 9), [
            'name' => 'Web Driver Renamed',
            'username' => 'web.driver@madbouli.test',
            'password' => null,
            'is_active' => true,
        ])
        ->assertOk();

    $webAccount->refresh();
    expect($webAccount->name)->toBe('Web Driver Renamed')
        ->and($webAccount->username)->toBeNull()
        ->and($webAccount->email)->toBe('web.driver@madbouli.test');
});
