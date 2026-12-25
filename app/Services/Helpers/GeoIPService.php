<?php

namespace App\Services\Helpers;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Psr\Log\LoggerInterface;

class GeoIPService
{
    public function __construct(private LoggerInterface $logger) {}

    /**
     * Resolve an IP address to country information.
     *
     * @return array{country: string, code: string}|null
     */
    public function getCountryInfo(string $ip): ?array
    {
        if (! $this->isPublicIP($ip)) {
            return [
                'country' => 'Local Network',
                'code' => 'LOCAL',
            ];
        }

        // Per provider, so switching to another one doesn't serve the last one's answers for a day.
        return Cache::remember('geoip:v3:'.config('services.geoip.provider').':'.$ip, 86400, function () use ($ip) {
            try {
                $response = $this->lookup($ip);

                if ($response->successful()) {
                    $data = $response->json();
                    if (! ($data['error'] ?? false)) {
                        // InternetData nests the country, ipapi.co does not.
                        return [
                            'country' => ($data['location']['country_name'] ?? $data['country_name'] ?? '') ?: 'Unknown',
                            'code' => ($data['location']['country'] ?? $data['country_code'] ?? '') ?: 'UN',
                        ];
                    }
                }

                $this->logger->warning('GeoIP resolution failed for IP: '.$ip, [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            } catch (\Exception $e) {
                $this->logger->error('GeoIP resolution exception for IP: '.$ip.' - '.$e->getMessage());
            }

            return null;
        });
    }

    /**
     * Ask the configured provider about an address.
     */
    private function lookup(string $ip): Response
    {
        $request = Http::acceptJson()->timeout(5);

        if (config('services.geoip.provider') === 'internetdata') {
            $key = config('services.geoip.internetdata_key');

            return ($key ? $request->withToken($key) : $request)->get('https://api.internetdata.io/'.$ip);
        }

        return $request->get('https://ipapi.co/'.$ip.'/json/');
    }

    /**
     * Determine if an IP address is a public WAN address.
     */
    private function isPublicIP(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }
}
