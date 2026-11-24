<?php

use App\Models\User;
use Laravel\Fortify\Features;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

function fakeStaffGoogleUser(
    string $id = 'staff-google-123',
    string $name = 'موظف جوجل',
    string $email = 'admin@madbouli.com',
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

function mockStaffGoogleSocialite(?SocialiteUserContract $user = null, bool $shouldFail = false): void
{
    $driver = Mockery::mock('Laravel\Socialite\Two\AbstractProvider');
    $driver->shouldIgnoreMissing();

    if ($shouldFail) {
        $driver->shouldReceive('user')->once()->andThrow(new RuntimeException('OAuth failed'));
    } else {
        $driver->shouldReceive('user')->zeroOrMoreTimes()->andReturn($user ?? fakeStaffGoogleUser());
    }

    $driver->shouldReceive('scopes')->zeroOrMoreTimes()->andReturnSelf();
    $driver->shouldReceive('redirectUrl')->zeroOrMoreTimes()->andReturnSelf();
    $driver->shouldReceive('redirect')
        ->zeroOrMoreTimes()
        ->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));

    Socialite::shouldReceive('driver')
        ->with('google')
        ->andReturn($driver);
}

test('guest can redirect to staff google oauth', function () {
    mockStaffGoogleSocialite();

    $this->get(route('auth.google'))
        ->assertRedirect('https://accounts.google.com/o/oauth2/auth');
});

test('staff google callback logs in an existing user by email and links google id', function () {
    $user = User::factory()->admin()->create([
        'email' => 'admin@madbouli.com',
        'google_id' => null,
    ]);

    mockStaffGoogleSocialite(fakeStaffGoogleUser(
        id: 'staff-google-link',
        email: 'admin@madbouli.com',
    ));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route($user->dashboardRoute()));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->google_id)->toBe('staff-google-link');
});

test('staff google callback logs in an existing user by google id', function () {
    $user = User::factory()->admin()->create([
        'email' => 'linked@madbouli.com',
        'google_id' => 'staff-google-123',
    ]);

    mockStaffGoogleSocialite(fakeStaffGoogleUser(
        id: 'staff-google-123',
        email: 'linked@madbouli.com',
    ));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route($user->dashboardRoute()));

    $this->assertAuthenticatedAs($user);
});

test('staff google callback does not create a new user for unknown emails', function () {
    mockStaffGoogleSocialite(fakeStaffGoogleUser(
        id: 'unknown-google',
        email: 'unknown.staff@example.com',
    ));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
    expect(User::query()->where('email', 'unknown.staff@example.com')->exists())->toBeFalse();
});

test('staff google callback redirects to two factor challenge when enabled', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    $user = User::factory()->admin()->withTwoFactor()->create([
        'email' => '2fa.admin@madbouli.com',
        'google_id' => null,
    ]);

    mockStaffGoogleSocialite(fakeStaffGoogleUser(
        id: 'staff-2fa-google',
        email: '2fa.admin@madbouli.com',
    ));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHas('login.id', $user->id);

    $this->assertGuest();
});

test('staff google callback redirects to login when oauth fails', function () {
    mockStaffGoogleSocialite(shouldFail: true);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
