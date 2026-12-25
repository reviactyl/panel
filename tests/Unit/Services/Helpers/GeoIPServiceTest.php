<?php

namespace Tests\Unit\Services\Helpers;

use App\Services\Helpers\GeoIPService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

class GeoIPServiceTest extends TestCase
{
    private GeoIPService $service;

    private $logger;

    protected function setUp(): void
    {
        parent::setUp();
        $this->logger = \Mockery::mock(LoggerInterface::class);
        $this->service = new GeoIPService($this->logger);
        Cache::flush();
    }

    public function test_it_returns_local_network_for_loopback_ipv4()
    {
        $info = $this->service->getCountryInfo('127.0.0.1');

        $this->assertEquals('Local Network', $info['country']);
        $this->assertEquals('LOCAL', $info['code']);
    }

    public function test_it_returns_local_network_for_loopback_ipv6()
    {
        $info = $this->service->getCountryInfo('::1');

        $this->assertEquals('Local Network', $info['country']);
        $this->assertEquals('LOCAL', $info['code']);
    }

    public function test_it_returns_local_network_for_private_ipv4_ranges()
    {
        $privateIps = ['10.0.0.1', '172.16.0.1', '192.168.1.1']; // Private IP Ranges for Class A, B, and C (RFC1918)

        foreach ($privateIps as $ip) {
            $info = $this->service->getCountryInfo($ip);
            $this->assertEquals('Local Network', $info['country'], "Failed for $ip");
            $this->assertEquals('LOCAL', $info['code']);
        }
    }

    public function test_it_returns_local_network_for_private_ipv6_ranges()
    {
        $privateIps = ['fc00::1', 'fd00::1']; // Unique Local Address (ULA) range for IPv6 (RFC4193 [Proposed Standard, but sometimes treated as private])

        foreach ($privateIps as $ip) {
            $info = $this->service->getCountryInfo($ip);
            $this->assertEquals('Local Network', $info['country'], "Failed for $ip");
            $this->assertEquals('LOCAL', $info['code']);
        }
    }

    public function test_it_resolves_public_ip_and_caches_result()
    {
        $ip = '8.8.8.8';
        Http::fake([
            'https://ipapi.co/*/json/' => Http::response([
                'country_name' => 'United States',
                'country_code' => 'US',
            ]),
        ]);

        $info = $this->service->getCountryInfo($ip);

        $this->assertEquals('United States', $info['country']);
        $this->assertEquals('US', $info['code']);

        // Second call should be from cache, no new HTTP request
        $info2 = $this->service->getCountryInfo($ip);
        $this->assertEquals($info, $info2);

        Http::assertSentCount(1);
        Http::assertSent(fn ($request): bool => str_starts_with($request->url(), 'https://'));
    }

    public function test_it_returns_null_on_api_failure_and_does_not_throw_exception()
    {
        $ip = '8.8.8.8';
        Http::fake([
            'https://ipapi.co/*/json/' => Http::response([], 500),
        ]);

        $this->logger->shouldReceive('warning')->once();

        $info = $this->service->getCountryInfo($ip);

        $this->assertNull($info);
    }

    public function test_it_uses_ipapi_when_no_provider_is_configured()
    {
        config(['services.geoip.provider' => 'ipapi']);
        Http::fake([
            'https://ipapi.co/*' => Http::response([
                'country_name' => 'United States',
                'country_code' => 'US',
            ]),
        ]);

        $info = $this->service->getCountryInfo('8.8.8.8');

        $this->assertEquals(['country' => 'United States', 'code' => 'US'], $info);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://ipapi.co/8.8.8.8/json/');
    }

    public function test_it_resolves_through_ip2location_without_a_key()
    {
        config(['services.geoip.provider' => 'ip2location', 'services.geoip.ip2location_key' => null]);
        Http::fake([
            'https://api.ip2location.io/*' => Http::response([
                'country_code' => 'US',
                'country_name' => 'United States of America',
            ]),
        ]);

        $info = $this->service->getCountryInfo('8.8.8.8');

        $this->assertEquals(['country' => 'United States of America', 'code' => 'US'], $info);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://api.ip2location.io/?ip=8.8.8.8'
            && ! $request->hasHeader('Authorization'));
    }

    public function test_it_sends_the_ip2location_key_as_a_bearer_token_when_one_is_set()
    {
        config(['services.geoip.provider' => 'ip2location', 'services.geoip.ip2location_key' => 'test-key']);
        Http::fake([
            'https://api.ip2location.io/*' => Http::response([
                'country_code' => 'US',
                'country_name' => 'United States of America',
            ]),
        ]);

        $info = $this->service->getCountryInfo('8.8.8.8');

        $this->assertEquals(['country' => 'United States of America', 'code' => 'US'], $info);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://api.ip2location.io/?ip=8.8.8.8'
            && $request->hasHeader('Authorization', 'Bearer test-key'));
    }

    public function test_it_returns_null_when_ip2location_returns_an_error()
    {
        config(['services.geoip.provider' => 'ip2location', 'services.geoip.ip2location_key' => null]);
        Http::fake([
            'https://api.ip2location.io/*' => Http::response([
                'error' => [
                    'error_code' => 10000,
                    'error_message' => 'Invalid API key or insufficient query.',
                ],
            ]),
        ]);

        $this->logger->shouldReceive('warning')->once();

        $this->assertNull($this->service->getCountryInfo('8.8.8.8'));
    }

    protected function tearDown(): void
    {
        \Mockery::close();
        parent::tearDown();
    }
}
