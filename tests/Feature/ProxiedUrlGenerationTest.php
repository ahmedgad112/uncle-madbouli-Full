<?php

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\URL;

afterEach(function () {
    URL::forceRootUrl(null);
    URL::forceScheme(null);
});

test('generated urls use APP_URL when the request arrives through a proxy host in production', function () {
    app()['env'] = 'production';
    config(['app.url' => 'https://uncle-madbouli.com']);

    $this->call('GET', 'http://uncle-madbouli.halwanyibrahimelghfer.com/some-page');

    (new AppServiceProvider(app()))->boot();

    expect(url('/login'))->toBe('https://uncle-madbouli.com/login');
});

test('generated urls keep the request host outside production', function () {
    config(['app.url' => 'https://uncle-madbouli.com']);

    $this->call('GET', 'http://localhost/some-page');

    (new AppServiceProvider(app()))->boot();

    expect(url('/login'))->toBe('http://localhost/login');
});

test('local requests keep the request host in production', function () {
    app()['env'] = 'production';
    config(['app.url' => 'https://uncle-madbouli.com']);

    $this->call('GET', 'http://127.0.0.1:8000/login');

    (new AppServiceProvider(app()))->boot();

    expect(url('/login'))->toBe('http://127.0.0.1:8000/login');
});
