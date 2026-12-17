<?php

namespace Tests\Feature;

use Tests\TestCase;

class TrustedProxyConfigTest extends TestCase
{
    public function test_health_endpoint_returns_ok_and_does_not_trust_proxy_headers_by_default(): void
    {
        $this->assertNull(config('trustedproxy.proxies'));

        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ])->get('/up');

        $response->assertOk();
        $this->assertFalse(request()->isSecure());
    }

    public function test_configured_trusted_proxies_honors_forwarded_https_header(): void
    {
        config(['trustedproxy.proxies' => '127.0.0.1']);

        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_PORT' => '443',
        ])->get('/up');

        $response->assertOk();
        $this->assertTrue(request()->isSecure());
    }
}
