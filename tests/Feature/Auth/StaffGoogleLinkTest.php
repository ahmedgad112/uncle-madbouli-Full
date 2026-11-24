<?php

use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

function fakeLinkGoogleUser(
    string $id = 'link-google-123',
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

function mockLinkGoogleSocialite(?SocialiteUser $user = null, bool $shouldFail = false): void
{
    $driver = Mockery::mock('Laravel\Socialite\Two\AbstractProvider');
    $driver->shouldIgnoreMissing();

    if ($shouldFail) {
        $driver->shouldReceive('user')->once()->andThrow(new RuntimeException('OAuth failed'));
    } else {
        $driver->shouldReceive('user')->zeroOrMoreTimes()->andReturn($user ?? fakeLinkGoogleUser());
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

test('authenticated staff can start google account linking', function () {
    $user = User::factory()->admin()->create([
        'email' => 'admin@madbouli.com',
        'google_id' => null,
    ]);

    mockLinkGoogleSocialite();

    $this->actingAs($user)
        ->get(route('settings.google.link'))
        ->assertRedirect('https://accounts.google.com/o/oauth2/auth')
        ->assertSessionHas('google_oauth_intent', 'link');
});

test('staff already linked to google is redirected from link route', function () {
    $user = User::factory()->admin()->create([
        'email' => 'admin@madbouli.com',
        'google_id' => 'already-linked',
    ]);

    $this->actingAs($user)
        ->get(route('settings.google.link'))
        ->assertRedirect(route('profile.edit'));
});

test('authenticated staff can link google account from profile callback', function () {
    $user = User::factory()->admin()->create([
        'email' => 'admin@madbouli.com',
        'google_id' => null,
    ]);

    mockLinkGoogleSocialite(fakeLinkGoogleUser(
        id: 'profile-link-google',
        email: 'admin@madbouli.com',
    ));

    $this->actingAs($user)
        ->withSession(['google_oauth_intent' => 'link'])
        ->get(route('auth.google.callback'))
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh()->google_id)->toBe('profile-link-google');
});

test('google link requires matching email', function () {
    $user = User::factory()->admin()->create([
        'email' => 'admin@madbouli.com',
        'google_id' => null,
    ]);

    mockLinkGoogleSocialite(fakeLinkGoogleUser(
        id: 'other-google',
        email: 'other@example.com',
    ));

    $this->actingAs($user)
        ->withSession(['google_oauth_intent' => 'link'])
        ->get(route('auth.google.callback'))
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh()->google_id)->toBeNull();
});

test('google link rejects google id already used by another staff user', function () {
    User::factory()->admin()->create([
        'email' => 'other@madbouli.com',
        'google_id' => 'taken-google-id',
    ]);

    $user = User::factory()->admin()->create([
        'email' => 'admin@madbouli.com',
        'google_id' => null,
    ]);

    mockLinkGoogleSocialite(fakeLinkGoogleUser(
        id: 'taken-google-id',
        email: 'admin@madbouli.com',
    ));

    $this->actingAs($user)
        ->withSession(['google_oauth_intent' => 'link'])
        ->get(route('auth.google.callback'))
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh()->google_id)->toBeNull();
});

test('authenticated staff can unlink google account', function () {
    $user = User::factory()->admin()->create([
        'email' => 'admin@madbouli.com',
        'google_id' => 'linked-google',
    ]);

    $this->actingAs($user)
        ->delete(route('settings.google.unlink'))
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh()->google_id)->toBeNull();
});

test('guest cannot access google link route', function () {
    $this->get(route('settings.google.link'))
        ->assertRedirect(route('login'));
});
