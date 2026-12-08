<?php

namespace App\Services\Webhooks;

use App\Exceptions\Service\Webhook\WebhookEndpointException;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class WebhookDeliveryService
{
    public const USER_AGENT = 'Reviactyl-Webhooks/1.0';

    public function __construct(private WebhookEndpointGuard $guard) {}

    /**
     * @param  array{event: string, timestamp: string, data: array<string, mixed>}  $payload
     */
    public function send(Webhook $webhook, array $payload, ?string $uuid = null): WebhookDelivery
    {
        // Normalize malformed UTF-8 before persisting the payload as JSON.
        $payload = json_decode(
            json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        $uuid ??= Str::uuid()->toString();

        /** @var WebhookDelivery $delivery */
        $delivery = WebhookDelivery::query()->firstOrNew(['uuid' => $uuid]);
        $delivery->fill([
            'webhook_id' => $webhook->id,
            'event' => $payload['event'],
            'payload' => $payload,
            'attempts' => $delivery->attempts + 1,
            'successful' => false,
            'status_code' => null,
            'response' => null,
        ]);

        $started = microtime(true);

        try {
            $body = json_encode(
                $webhook->isDiscord()
                    ? DiscordMessage::render($webhook, $payload)
                    : ['id' => $uuid, ...$payload],
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR,
            );

            // Validate the configured endpoint before adding Discord's query parameter.
            $target = $this->guard->resolve($webhook->endpoint);
            $endpoint = $this->requestEndpoint($webhook);

            $response = Http::withHeaders($this->headers($webhook, $payload['event'], $uuid, $body))
                ->withOptions($this->options($target))
                ->connectTimeout(5)
                ->timeout((int) config('webhooks.timeout', 10))
                ->withBody($body, 'application/json')
                ->post($endpoint);

            $delivery->status_code = $response->status();
            $delivery->successful = $response->successful();
            $delivery->response = $this->excerpt($response->body());
            $delivery->retryAfter = $this->retryAfter($response);
        } catch (WebhookEndpointException $exception) {
            $delivery->response = $exception->getMessage();
        } catch (\JsonException) {
            $delivery->response = 'The webhook payload could not be encoded as JSON.';
        } catch (\Throwable) {
            // The underlying message names the full endpoint, which is usually the secret.
            $delivery->response = trans('admin/webhooks.errors.unreachable', ['host' => $webhook->endpointHost()]);
        }

        $delivery->duration_ms = (int) round((microtime(true) - $started) * 1000);
        $delivery->save();

        return $delivery;
    }

    /**
     * Preserve existing webhook query parameters and enable Components V2 only for Discord.
     */
    private function requestEndpoint(Webhook $webhook): string
    {
        $endpoint = $webhook->endpoint;
        if (! $webhook->isDiscord()) {
            return $endpoint;
        }

        $fragment = '';
        $fragmentPosition = strpos($endpoint, '#');
        if ($fragmentPosition !== false) {
            $fragment = substr($endpoint, $fragmentPosition);
            $endpoint = substr($endpoint, 0, $fragmentPosition);
        }

        $parts = explode('?', $endpoint, 2);
        $query = [];
        if (isset($parts[1]) && $parts[1] !== '') {
            $query = array_values(array_filter(
                explode('&', $parts[1]),
                static function (string $parameter): bool {
                    if ($parameter === '') {
                        return false;
                    }

                    $key = rawurldecode(explode('=', $parameter, 2)[0]);

                    return strtolower($key) !== 'with_components';
                },
            ));
        }

        $query[] = 'with_components=true';

        return $parts[0].'?'.implode('&', $query).$fragment;
    }

    /** @return array<string, string> */
    private function headers(Webhook $webhook, string $event, string $uuid, string $body): array
    {
        $headers = [];

        if (! $webhook->isDiscord()) {
            foreach ($webhook->headers ?? [] as $name => $value) {
                $name = trim((string) $name);
                if (! preg_match(Webhook::HEADER_NAME_PATTERN, $name)
                    || in_array(strtolower($name), Webhook::RESERVED_HEADERS, true)
                    || preg_match('/[\r\n]/', (string) $value)) {
                    continue;
                }

                $headers[$name] = (string) $value;
            }

            $headers['X-Webhook-Event'] = $event;
            $headers['X-Webhook-Delivery'] = $uuid;

            if (! empty($webhook->secret)) {
                $headers['X-Webhook-Signature'] = 'sha256='.hash_hmac('sha256', $body, $webhook->secret);
            }
        }

        $headers['User-Agent'] = self::USER_AGENT;

        return $headers;
    }

    /**
     * @param  array{host: string, port: int, address: string}|null  $target
     * @return array<string, mixed>
     */
    private function options(?array $target): array
    {
        $options = ['allow_redirects' => false];
        if ($target !== null && $target['host'] !== $target['address']) {
            if (! extension_loaded('curl')) {
                throw new WebhookEndpointException(trans('admin/webhooks.errors.curl_required'));
            }

            $address = str_contains($target['address'], ':') ? '['.$target['address'].']' : $target['address'];
            $options['curl'] = [CURLOPT_RESOLVE => [$target['host'].':'.$target['port'].':'.$address]];
        }

        return $options;
    }

    /**
     * How many seconds the endpoint asked us to wait before trying again, if it did.
     *
     * Discord and most HTTP APIs answer a rate limited request with a Retry-After header;
     * Discord also repeats the wait in the JSON body.
     */
    private function retryAfter(Response $response): ?int
    {
        if (! in_array($response->status(), [429, 503], true)) {
            return null;
        }

        $seconds = null;
        $header = trim($response->header('Retry-After'));
        if ($header !== '' && is_numeric($header)) {
            $seconds = (float) $header;
        } elseif (str_contains($header, 'GMT') && ($date = strtotime($header)) !== false) {
            $seconds = $date - now()->getTimestamp();
        } else {
            $wait = $response->json('retry_after');
            if (is_numeric($wait)) {
                $seconds = (float) $wait;
            }
        }

        if ($seconds === null || $seconds < 0) {
            return null;
        }

        return (int) max(1, min(WebhookDelivery::MAX_RETRY_AFTER, ceil($seconds)));
    }

    private function excerpt(string $body): ?string
    {
        $body = trim($body);

        return $body === '' ? null : Str::limit($body, WebhookDelivery::RESPONSE_LIMIT);
    }
}
