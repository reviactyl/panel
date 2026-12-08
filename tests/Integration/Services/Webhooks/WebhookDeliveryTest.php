<?php

namespace Tests\Integration\Services\Webhooks;

use App\Jobs\Webhooks\DeliverWebhook;
use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\User;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use App\Services\Activity\ActivityLogService;
use App\Services\Webhooks\WebhookDeliveryService;
use App\Services\Webhooks\WebhookDispatcher;
use App\Services\Webhooks\WebhookEvents;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\Integration\IntegrationTestCase;

class WebhookDeliveryTest extends IntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('webhooks.allow_private_endpoints', true);
        Webhook::forgetSubscriptions();
    }

    public function test_model_changes_are_queued_for_the_webhooks_following_them(): void
    {
        Bus::fake([DeliverWebhook::class]);

        $following = Webhook::factory()->create(['events' => ['model:location.created', 'model:location.updated']]);
        Webhook::factory()->create(['events' => ['model:location.created'], 'enabled' => false]);
        Webhook::factory()->create(['events' => ['model:node.created']]);

        $location = Location::factory()->create(['short' => 'ams']);

        Bus::assertDispatchedTimes(DeliverWebhook::class, 1);
        Bus::assertDispatched(DeliverWebhook::class, fn (DeliverWebhook $job) => $job->webhook === $following->id
            && $job->event === 'model:location.created'
            && $job->payload['data']['short'] === 'ams'
            && $job->payload['data']['id'] === $location->id);

        $location->touch();
        Bus::assertDispatchedTimes(DeliverWebhook::class, 1);

        $location->update(['long' => 'Amsterdam']);
        Bus::assertDispatched(DeliverWebhook::class, fn (DeliverWebhook $job) => $job->event === 'model:location.updated'
            && $job->payload['data']['changes'] === ['long']);

        $location->delete();
        Bus::assertDispatchedTimes(DeliverWebhook::class, 2);
    }

    public function test_model_events_include_the_authenticated_actor_when_available(): void
    {
        Bus::fake([DeliverWebhook::class]);

        Webhook::factory()->create(['events' => ['model:location.updated']]);
        $actor = User::factory()->create(['username' => 'panel-admin']);
        $location = Location::factory()->create();

        $this->actingAs($actor);
        $location->update(['long' => 'Amsterdam']);

        Bus::assertDispatched(DeliverWebhook::class, function (DeliverWebhook $job) use ($actor): bool {
            $this->assertSame($actor->id, $job->payload['data']['actor']['id']);
            $this->assertSame('panel-admin', $job->payload['data']['actor']['name']);

            return true;
        });
    }

    public function test_secrets_never_leave_the_panel(): void
    {
        Bus::fake([DeliverWebhook::class]);
        Webhook::factory()->create(['events' => ['model:user.created', 'user:api-key.create']]);

        $user = User::factory()->create(['totp_secret' => 'hunter2']);

        Bus::assertDispatched(DeliverWebhook::class, function (DeliverWebhook $job) use ($user) {
            $this->assertSame($user->email, $job->payload['data']['email']);
            $this->assertArrayNotHasKey('password', $job->payload['data']);
            $this->assertArrayNotHasKey('totp_secret', $job->payload['data']);

            return true;
        });

        $activity = app(ActivityLogService::class)
            ->actor($user)
            ->subject($user)
            ->event('user:api-key.create')
            ->property(['identifier' => 'abc', 'token' => 'hunter2'])
            ->log();
        app(WebhookDispatcher::class)->activity($activity);

        Bus::assertDispatched(DeliverWebhook::class, fn (DeliverWebhook $job) => $job->event === 'user:api-key.create'
            && $job->payload['data']['properties'] === ['identifier' => 'abc']
            && $job->payload['data']['actor'] === ['type' => 'user', 'id' => $user->id, 'name' => $user->username]
            && $job->payload['data']['subjects'] === [['type' => 'user', 'id' => $user->id, 'name' => $user->username]]);
    }

    public function test_logged_activity_reaches_webhooks_with_its_subjects(): void
    {
        Bus::fake([DeliverWebhook::class]);
        // Activity events are faked for every integration test, this one needs the real thing.
        Event::swap((fn () => $this->dispatcher)->call(Event::getFacadeRoot()));

        Webhook::factory()->create(['events' => ['user:api-key.create']]);
        $user = User::factory()->create();

        app(ActivityLogService::class)->actor($user)->subject($user)->event('user:api-key.create')->log();
        app(ActivityLogService::class)->actor($user)->subject($user)->event('user:api-key.delete')->log();

        Bus::assertDispatchedTimes(DeliverWebhook::class, 1);
        Bus::assertDispatched(DeliverWebhook::class, fn (DeliverWebhook $job) => $job->event === 'user:api-key.create'
            && $job->payload['data']['subjects'] === [['type' => 'user', 'id' => $user->id, 'name' => $user->username]]);

        // A startup variable can be a password, so its values stay on the panel.
        Webhook::factory()->create(['events' => ['server:startup.edit']]);
        app(ActivityLogService::class)->actor($user)->event('server:startup.edit')
            ->property(['variable' => 'RCON_PASSWORD', 'old' => 'hunter1', 'new' => 'hunter2'])
            ->log();

        Bus::assertDispatched(DeliverWebhook::class, fn (DeliverWebhook $job) => $job->event === 'server:startup.edit'
            && $job->payload['data']['properties'] === ['variable' => 'RCON_PASSWORD']);
    }

    public function test_standard_webhook_is_signed_and_recorded(): void
    {
        Http::fake(['*' => Http::response('ok', 202)]);

        $webhook = Webhook::factory()->create([
            'secret' => 'shh',
            'headers' => ['Authorization' => 'Bearer abc', 'Host' => 'evil.test', "Bad\nName" => 'x'],
        ]);
        $payload = app(WebhookDispatcher::class)->sample();

        (new DeliverWebhook($webhook->id, $payload['event'], $payload, '11111111-1111-4111-8111-111111111111'))
            ->handle(app(WebhookDeliveryService::class));

        Http::assertSent(function (Request $request) use ($webhook, $payload) {
            $this->assertSame($webhook->endpoint, $request->url());
            $this->assertSame('POST', $request->method());
            $this->assertSame(['id' => '11111111-1111-4111-8111-111111111111', ...$payload], $request->data());
            $this->assertSame('Bearer abc', $request->header('Authorization')[0]);
            $this->assertNotSame('evil.test', $request->header('Host')[0] ?? null);
            $this->assertSame($payload['event'], $request->header('X-Webhook-Event')[0]);
            $this->assertSame('11111111-1111-4111-8111-111111111111', $request->header('X-Webhook-Delivery')[0]);
            $this->assertSame('sha256='.hash_hmac('sha256', $request->body(), 'shh'), $request->header('X-Webhook-Signature')[0]);

            return true;
        });

        $delivery = WebhookDelivery::query()->sole();
        $this->assertTrue($delivery->successful);
        $this->assertSame(202, $delivery->status_code);
        $this->assertSame(1, $delivery->attempts);
        $this->assertSame('ok', $delivery->response);
        $this->assertEquals($payload, $delivery->payload);
        $this->assertFalse($delivery->shouldRetry());
    }

    public function test_failed_delivery_counts_attempts_and_disabled_webhook_is_skipped(): void
    {
        Http::fake(['*' => Http::sequence()->push('down', 503)->push('gone', 404)]);

        $webhook = Webhook::factory()->create();
        $payload = app(WebhookDispatcher::class)->sample();
        $service = app(WebhookDeliveryService::class);

        $delivery = $service->send($webhook, $payload, '22222222-2222-4222-8222-222222222222');
        $this->assertFalse($delivery->successful);
        $this->assertTrue($delivery->shouldRetry());

        $delivery = $service->send($webhook, $payload, '22222222-2222-4222-8222-222222222222');
        $this->assertSame(2, $delivery->attempts);
        $this->assertSame(404, $delivery->status_code);
        $this->assertFalse($delivery->shouldRetry());
        $this->assertDatabaseCount('webhook_deliveries', 1);

        Http::fake(fn () => throw new \RuntimeException('https://hooks.example.com/secret-token broke'));
        $delivery = $service->send($webhook, $payload);
        $this->assertTrue($delivery->exists);
        $this->assertTrue($delivery->shouldRetry());
        $this->assertStringNotContainsString('secret-token', (string) $delivery->response);

        $webhook->update(['enabled' => false]);
        (new DeliverWebhook($webhook->id, $payload['event'], $payload))->handle($service);
        $this->assertDatabaseCount('webhook_deliveries', 2);
    }

    public function test_job_releases_with_the_requested_delay_and_falls_back_to_its_backoff(): void
    {
        $this->freezeTime();
        Http::fake(['*' => Http::sequence()
            ->push('', 429, ['Retry-After' => '7'])
            ->push(['retry_after' => 1.2], 429)
            ->push('', 503, ['Retry-After' => now()->addSeconds(15)->toRfc7231String()])
            ->push('', 503, ['Retry-After' => str_repeat('9', 30)])
            ->push('down', 500)
            ->push('', 429, ['Retry-After' => '10'])]);

        config()->set('webhooks.tries', 3);
        $webhook = Webhook::factory()->create();
        $payload = app(WebhookDispatcher::class)->sample();
        $service = app(WebhookDeliveryService::class);

        foreach ([[1, 7], [1, 2], [1, 15], [1, 900], [2, 60], [3, null]] as [$attempt, $delay]) {
            $job = new DeliverWebhook($webhook->id, $payload['event'], $payload);
            $queueJob = \Mockery::mock(Job::class);
            $queueJob->allows('attempts')->andReturn($attempt);
            if ($delay === null) {
                $queueJob->shouldNotReceive('release');
            } else {
                $queueJob->expects('release')->with($delay);
            }

            $job->setJob($queueJob)->handle($service);
        }
    }

    public function test_backup_preview_and_recycle_bin_events_can_be_followed(): void
    {
        Bus::fake([DeliverWebhook::class]);

        $events = ['server:backup.preview', 'server:file.recycle', 'server:file.restore'];
        foreach ($events as $event) {
            $this->assertContains($event, WebhookEvents::all());
        }

        $webhook = Webhook::factory()->create(['events' => $events]);
        foreach ($events as $event) {
            $activity = app(ActivityLogService::class)->event($event)->log();
            app(WebhookDispatcher::class)->activity($activity);
            Bus::assertDispatched(DeliverWebhook::class, fn (DeliverWebhook $job) => $job->webhook === $webhook->id
                && $job->event === $event);
        }
    }

    public function test_discord_console_card_omits_the_command_from_automatic_details(): void
    {
        Http::fake(['*' => Http::response('', 204)]);

        $webhook = Webhook::factory()->create([
            'type' => Webhook::TYPE_DISCORD,
            'endpoint' => 'https://discord.com/api/webhooks/1/token',
        ]);
        $payload = app(WebhookDispatcher::class)->envelope('server:console.command', [
            'actor' => ['name' => 'example-user'],
            'properties' => ['command' => 'example-command synthetic-secret'],
        ]);

        app(WebhookDeliveryService::class)->send($webhook, $payload);

        Http::assertSent(function (Request $request): bool {
            $this->assertStringContainsString('example-user', $request->body());
            $this->assertStringNotContainsString('synthetic-secret', $request->body());

            return true;
        });
    }

    public function test_private_endpoints_are_refused_unless_allowed(): void
    {
        Http::fake();
        config()->set('webhooks.allow_private_endpoints', false);

        foreach (['http://127.0.0.1/hook', 'http://169.254.169.254/latest', 'http://[::ffff:10.0.0.1]/hook', 'http://192.168.1.10:8080/'] as $endpoint) {
            $delivery = app(WebhookDeliveryService::class)->send(
                Webhook::factory()->create(['endpoint' => $endpoint]),
                app(WebhookDispatcher::class)->sample(),
            );

            $this->assertFalse($delivery->successful, $endpoint);
            $this->assertNull($delivery->status_code);
            $this->assertStringContainsString('private or reserved', (string) $delivery->response);
        }

        Http::assertNothingSent();
    }

    public function test_discord_webhook_posts_a_message_built_from_its_template(): void
    {
        Http::fake(['*' => Http::response('', 204)]);

        $webhook = Webhook::factory()->create([
            'type' => Webhook::TYPE_DISCORD,
            'endpoint' => 'https://discord.com/api/webhooks/1/token?wait=true&thread_id=42&with_components=false',
            'secret' => 'ignored',
            'message' => [
                'content' => '{{data.name}} says "hi" {{nope}}',
                'title' => '{{label}}',
                'description' => '{{summary}}',
                'color' => '#ff0000',
            ],
        ]);

        app(WebhookDeliveryService::class)->send($webhook, app(WebhookDispatcher::class)->sample());

        Http::assertSent(function (Request $request) {
            $query = [];
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            $this->assertSame('true', $query['with_components'] ?? null);
            $this->assertSame('true', $query['wait'] ?? null);
            $this->assertSame('42', $query['thread_id'] ?? null);
            $this->assertSame('POST', $request->method());

            $data = $request->data();
            $this->assertSame(32768, $data['flags']);
            $this->assertArrayNotHasKey('content', $data);
            $this->assertArrayNotHasKey('embeds', $data);
            $this->assertArrayNotHasKey('data', $data);
            $this->assertSame(['parse' => []], $data['allowed_mentions']);

            $container = $data['components'][0];
            $this->assertSame(17, $container['type']);
            $this->assertSame(0xFF0000, $container['accent_color']);
            $this->assertLessThanOrEqual(10, count($container['components']));

            $message = implode("\n", $this->textDisplayContents($data['components']));
            $this->assertStringContainsString('Example Server says "hi" {{nope}}', $message);
            $this->assertStringContainsString('Server created', $message);
            $this->assertStringContainsString("**Resource**\nServer", $message);
            $this->assertStringContainsString("**Record**\n", $message);
            $this->assertStringNotContainsString('\\n', $message);
            $this->assertStringContainsString('Example Server', $message);
            $this->assertStringContainsString('Memory', $message);
            $this->assertEmpty($request->header('X-Webhook-Signature'));

            return true;
        });

        $this->assertSame(Webhook::TYPE_DISCORD, Webhook::typeForEndpoint('https://canary.discord.com/api/webhooks/1/abc'));
        $this->assertSame(Webhook::TYPE_STANDARD, Webhook::typeForEndpoint('https://discord.com.evil.test/api/webhooks/1/abc'));
    }

    public function test_discord_webhook_includes_activity_details_without_exposing_secrets(): void
    {
        Http::fake(['*' => Http::response('', 204)]);

        $webhook = Webhook::factory()->create([
            'type' => Webhook::TYPE_DISCORD,
            'endpoint' => 'https://discord.com/api/webhooks/1/token',
        ]);

        $payload = [
            'event' => 'server:power.start',
            'timestamp' => '2026-11-09T03:39:00+06:00',
            'data' => [
                'id' => 42,
                'description' => 'Power Start (Example SMP)',
                'ip' => '203.0.113.10',
                'actor' => ['type' => 'user', 'id' => 7, 'name' => 'example-user'],
                'subjects' => [['type' => 'server', 'id' => 3, 'name' => 'Example SMP']],
                'properties' => [
                    'signal' => 'start',
                    'memory' => 1024,
                    'api_token' => 'do-not-send',
                ],
            ],
        ];

        app(WebhookDeliveryService::class)->send($webhook, $payload);

        Http::assertSent(function (Request $request) {
            $data = $request->data();
            $text = implode("\n", $this->textDisplayContents($data['components']));

            $this->assertSame(32768, $data['flags']);
            $this->assertSame(0xFEE75C, $data['components'][0]['accent_color']);
            $this->assertStringContainsString('Performed by', $text);
            $this->assertStringContainsString('example-user', $text);
            $this->assertStringContainsString('Example SMP', $text);
            $this->assertStringContainsString('203.0.113.10', $text);
            $this->assertStringContainsString('Memory', $text);
            $this->assertStringContainsString("**Performed by**\n", $text);
            $this->assertStringNotContainsString('\\n', $text);
            $this->assertStringNotContainsString('do-not-send', $text);
            $this->assertStringNotContainsString('api_token', $text);

            return true;
        });
    }

    public function test_discord_webhook_keeps_long_saved_message_text(): void
    {
        Http::fake(['*' => Http::response('', 204)]);

        $content = str_repeat('§', 1000);
        $footer = str_repeat('¤', 1000);

        $webhook = Webhook::factory()->create([
            'type' => Webhook::TYPE_DISCORD,
            'endpoint' => 'https://discord.com/api/webhooks/1/token',
            'message' => [
                'content' => $content,
                'description' => '{{summary}}',
                'footer' => $footer,
            ],
        ]);

        app(WebhookDeliveryService::class)->send($webhook, app(WebhookDispatcher::class)->sample());

        Http::assertSent(function (Request $request) use ($content, $footer) {
            $data = $request->data();
            $textBlocks = $this->textDisplayContents($data['components']);
            $texts = implode("\n", $textBlocks);

            $this->assertStringContainsString($content, $texts);
            $this->assertStringContainsString($footer, $texts);
            $this->assertStringContainsString('Example Server', $texts);
            $this->assertStringContainsString('Resource', $texts);
            $this->assertLessThanOrEqual(4000, array_sum(array_map('mb_strlen', $textBlocks)));

            foreach ($textBlocks as $text) {
                $this->assertLessThanOrEqual(4000, mb_strlen($text));
            }

            $this->assertLessThanOrEqual(10, count($data['components'][0]['components']));
            $this->assertLessThanOrEqual(40, $this->componentCount($data['components']));

            return true;
        });
    }

    public function test_discord_webhook_sends_valid_json_when_payload_contains_invalid_utf8(): void
    {
        Http::fake(['*' => Http::response('', 204)]);

        $webhook = Webhook::factory()->create([
            'type' => Webhook::TYPE_DISCORD,
            'endpoint' => 'https://discord.com/api/webhooks/1/token',
            'message' => ['content' => '{{data.name}}'],
        ]);

        $payload = app(WebhookDispatcher::class)->sample();
        $payload['data']['name'] = "Bad \xC3\x28 name";

        app(WebhookDeliveryService::class)->send($webhook, $payload);

        Http::assertSent(function (Request $request) {
            $decoded = json_decode($request->body(), true, 512, JSON_THROW_ON_ERROR);
            $texts = implode("\n", $this->textDisplayContents($decoded['components']));

            $this->assertStringContainsString("Bad \u{FFFD}( name", $texts);
            $this->assertSame(32768, $decoded['flags']);

            return true;
        });
    }

    public function test_discord_message_stays_within_the_components_v2_text_limit(): void
    {
        Http::fake(['*' => Http::response('', 204)]);

        $webhook = Webhook::factory()->create([
            'type' => Webhook::TYPE_DISCORD,
            'endpoint' => 'https://discord.com/api/webhooks/1/token',
            'message' => [
                'content' => str_repeat('c', 2000),
                'description' => str_repeat('d', 4096),
                'footer' => str_repeat('f', 2048),
            ],
        ]);

        app(WebhookDeliveryService::class)->send($webhook, app(WebhookDispatcher::class)->sample());

        Http::assertSent(function (Request $request) {
            $data = $request->data();
            $texts = $this->textDisplayContents($data['components']);

            $this->assertLessThanOrEqual(4000, mb_strlen(implode('', $texts)));
            foreach ($texts as $text) {
                $this->assertLessThanOrEqual(4000, mb_strlen($text));
            }

            return true;
        });
    }

    public function test_old_deliveries_are_pruned(): void
    {
        $webhook = Webhook::factory()->create();
        foreach ([40, 5] as $index => $age) {
            $delivery = new WebhookDelivery(['uuid' => "3333333$index-3333-4333-8333-333333333333", 'webhook_id' => $webhook->id, 'event' => 'auth:success', 'payload' => []]);
            $delivery->save();
            WebhookDelivery::query()->whereKey($delivery->id)->update(['created_at' => Carbon::now()->subDays($age)]);
        }

        $this->artisan('model:prune', ['--model' => [WebhookDelivery::class]]);

        $this->assertSame(5, (int) round(WebhookDelivery::query()->sole()->created_at->diffInDays(Carbon::now())));
        $this->assertSame(0, ActivityLog::query()->count());
    }

    /**
     * @return string[]
     */
    private function textDisplayContents(array $components): array
    {
        $contents = [];

        foreach ($components as $component) {
            if (($component['type'] ?? null) === 10) {
                $contents[] = $component['content'];
            }

            if (isset($component['components']) && is_array($component['components'])) {
                $contents = [...$contents, ...$this->textDisplayContents($component['components'])];
            }
        }

        return $contents;
    }

    private function componentCount(array $components): int
    {
        $count = count($components);

        foreach ($components as $component) {
            if (isset($component['components']) && is_array($component['components'])) {
                $count += $this->componentCount($component['components']);
            }
        }

        return $count;
    }
}
