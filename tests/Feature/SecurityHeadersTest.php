<?php

test('content security policy restricts scripts to same origin and a response nonce', function () {
    $response = $this->get('/');
    $policy = $response->headers->get('Content-Security-Policy');
    preg_match('/script-src ([^;]+)/', $policy, $scriptSourceMatch);
    $scriptSource = $scriptSourceMatch[1] ?? '';

    $response->assertOk();
    expect($policy)
        ->toContain("object-src 'none'")
        ->toContain("script-src 'self' 'nonce-")
        ->and($scriptSource)->not->toContain("'unsafe-inline'")
        ->not->toContain('data:');

    preg_match("/script-src 'self' 'nonce-([^']+)'/", $policy, $nonceMatch);
    preg_match('/<script nonce="([^"]+)"/', $response->getContent(), $htmlNonceMatch);

    expect($nonceMatch[1] ?? null)->not->toBeNull()
        ->and($htmlNonceMatch[1] ?? null)->toBe($nonceMatch[1]);
});
