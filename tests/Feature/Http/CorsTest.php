<?php

declare(strict_types=1);

test('allows preflight requests from the configured frontend origin', function (): void {
    $response = $this->call('OPTIONS', '/api/v1/resumes', [], [], [], [
        'HTTP_ORIGIN' => 'https://apply-ai-ui.vercel.app',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
    ]);

    $response->assertHeader('Access-Control-Allow-Origin', 'https://apply-ai-ui.vercel.app');
});

test('does not grant CORS access to an unconfigured origin', function (): void {
    $origin = 'https://not-allowed.example.com';

    $response = $this->call('OPTIONS', '/api/v1/resumes', [], [], [], [
        'HTTP_ORIGIN' => $origin,
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
    ]);

    // With a single allowed origin Fruitcake emits a static ACAO header; browsers
    // block it because the value never matches a different requesting origin.
    expect($response->headers->get('Access-Control-Allow-Origin'))->not->toBe($origin);
});
