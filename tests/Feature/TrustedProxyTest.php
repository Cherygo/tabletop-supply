<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/proxy-probe', fn (Request $request) => [
            'secure' => $request->isSecure(),
            'ip' => $request->ip(),
            'url' => url('/cart'),
        ]);
    }

    public function test_configured_proxy_preserves_https_links_and_real_client_ip(): void
    {
        config(['trustedproxy.proxies' => ['172.29.110.2']]);

        $this->withServerVariables(['REMOTE_ADDR' => '172.29.110.2'])
            ->withHeaders([
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-For' => '203.0.113.7',
                'X-Forwarded-Host' => 'attacker.example',
                'X-Forwarded-Port' => '1234',
                'X-Forwarded-Prefix' => '/attacker',
            ])->get('http://shop.example.test/proxy-probe')
            ->assertOk()->assertExactJson([
                'secure' => true,
                'ip' => '203.0.113.7',
                'url' => 'https://shop.example.test/cart',
            ]);
    }

    public function test_other_addresses_cannot_spoof_scheme_or_client_ip(): void
    {
        config(['trustedproxy.proxies' => ['172.29.110.2']]);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '203.0.113.7'])
            ->get('http://shop.example.test/proxy-probe')
            ->assertOk()->assertExactJson([
                'secure' => false,
                'ip' => '203.0.113.9',
                'url' => 'http://shop.example.test/cart',
            ]);
    }

    public function test_empty_configuration_preserves_local_http_behavior(): void
    {
        config(['trustedproxy.proxies' => []]);

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '203.0.113.7'])
            ->get('http://localhost/proxy-probe')
            ->assertOk()->assertExactJson([
                'secure' => false,
                'ip' => '127.0.0.1',
                'url' => 'http://localhost/cart',
            ]);
    }
}
