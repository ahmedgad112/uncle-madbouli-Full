<?php

beforeEach(function () {
    config(['csp.enabled_while_hot_reloading' => true]);
});

test('html pages send an enforcing content security policy header', function () {
    $response = $this->get(route('home'));

    $response->assertOk();

    $policy = $response->headers->get('Content-Security-Policy');

    expect($policy)->not->toBeEmpty()
        ->and($policy)->toContain("default-src 'self'")
        ->and($policy)->toContain("script-src 'self'")
        ->and($policy)->toContain("'strict-dynamic'")
        ->and($policy)->toContain("style-src 'self'")
        ->and($policy)->toContain("style-src-attr 'unsafe-inline'")
        ->and($policy)->toContain('fonts.bunny.net')
        ->and($policy)->toContain('data:')
        ->and($policy)->toContain('blob:')
        ->and($policy)->toContain("frame-ancestors 'self'")
        ->and($policy)->toContain("object-src 'none'")
        ->and($policy)->toMatch("/'nonce-[^']+'/");
});

test('inline script and style tags share the content security policy nonce', function () {
    $response = $this->get(route('login'));

    $response->assertOk();

    $policy = (string) $response->headers->get('Content-Security-Policy');

    expect($policy)->toMatch("/'nonce-([^']+)'/");

    preg_match("/'nonce-([^']+)'/", $policy, $matches);

    $nonce = $matches[1];

    $response->assertSee('nonce="'.$nonce.'"', false);
});

test('content security policy headers are omitted when disabled', function () {
    config(['csp.enabled' => false]);

    $this->get(route('home'))
        ->assertOk()
        ->assertHeaderMissing('Content-Security-Policy');
});

test('html pages do not send oversized preload link headers', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertHeaderMissing('Link');
});
