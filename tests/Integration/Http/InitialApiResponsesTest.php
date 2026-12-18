<?php

namespace Tests\Integration\Http;

use App\Models\Permission;
use App\Models\User;
use App\Repositories\Agent\DaemonFileRepository;
use App\Repositories\Agent\DaemonServerRepository;
use App\Services\Helpers\GeoIPService;
use GuzzleHttp\Exception\TransferException;
use GuzzleHttp\Promise\Create;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;

class InitialApiResponsesTest extends HttpTestCase
{
    /**
     * @return array<string, string>
     */
    private function embedded(TestResponse $response): array
    {
        $html = $response->assertOk()->getContent();
        if (! preg_match('#<script type="application/json" id="reviactyl-initial-responses">(.*?)</script>#s', $html, $matches)) {
            return [];
        }

        return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    }

    private function apiOnly(array $embedded): array
    {
        return array_filter($embedded, fn (string $uri) => str_starts_with($uri, '/api/'), ARRAY_FILTER_USE_KEY);
    }

    private function assertMatchesApi(User $user, array $embedded): void
    {
        foreach ($embedded as $uri => $body) {
            $this->assertSame($this->actingAs($user)->getJson($uri)->assertOk()->getContent(), $body, "Embedded response for {$uri} differs from the API.");
        }
    }

    public function test_embedded_requests_share_only_the_current_pages_installation_check(): void
    {
        [$user] = $this->generateTestAccount();
        $this->actingAs($user);
        DB::enableQueryLog();
        foreach (['/', '/account'] as $path) {
            DB::flushQueryLog();
            $this->get($path)->assertOk();
            $checks = array_filter(DB::getQueryLog(), fn ($query) => preg_match('/from [`"]?migrations[`"]?/i', $query['query']));
            $this->assertCount(1, $checks);
        }
        DB::disableQueryLog();
    }

    public function test_dashboard_embeds_its_api_responses_exactly_as_the_api_returns_them(): void
    {
        [$user, $server] = $this->generateTestAccount();

        $embedded = $this->apiOnly($this->embedded($this->actingAs($user)->get('/?page=1')));

        $this->assertSame([
            '/api/client?include=category&page=1',
            '/api/client/account/categories',
            '/api/client/alerts?placement=dashboard',
            '/api/client/eggs',
            '/api/client/extensions',
            '/api/client/notifications?unread=0&page=1',
        ], array_keys($embedded));
        $this->assertSame($server->uuid, json_decode($embedded['/api/client?include=category&page=1'], true)['data'][0]['attributes']['uuid']);
        $this->assertMatchesApi($user, $embedded);
    }

    public function test_direct_console_fetches_authorized_history_once_and_reuses_it(): void
    {
        [$user, $server] = $this->generateTestAccount();
        $repository = $this->mock(DaemonServerRepository::class);
        $repository->shouldReceive('setServer')->andReturnSelf();
        $repository->shouldReceive('getDetailsAsync')->once()->with(null, 0.035)
            ->andReturn(Create::promiseFor(['state' => 'running', 'console_preview' => ['first line']]));

        $uri = "/api/client/servers/{$server->uuid}/websocket";
        $embedded = $this->embedded($this->actingAs($user)->get("/server/{$server->uuidShort}"));
        $this->assertSame(['first line'], json_decode($embedded[$uri], true)['data']['console_preview']);
        $this->getJson($uri)->assertOk()->assertJsonPath('data.console_preview', ['first line']);
    }

    public function test_missing_preview_does_not_prevent_a_socket_connection(): void
    {
        [$user, $server] = $this->generateTestAccount();
        $repository = $this->mock(DaemonServerRepository::class);
        $repository->shouldReceive('setServer')->andReturnSelf();
        $repository->shouldReceive('getDetailsAsync')->once()->with(null, 0.035)
            ->andReturn(Create::rejectionFor(new TransferException('timeout')));

        $embedded = $this->embedded($this->actingAs($user)->get("/server/{$server->uuidShort}"));
        $data = json_decode($embedded["/api/client/servers/{$server->uuid}/websocket"], true)['data'];
        $this->assertSame([], $data['console_preview']);
        $this->assertNotEmpty($data['token']);
    }

    public function test_direct_console_requires_socket_permission_before_reading_history(): void
    {
        [$user, $server] = $this->generateTestAccount([Permission::ACTION_FILE_READ]);
        $this->mock(DaemonServerRepository::class)->shouldNotReceive('getDetailsAsync');
        $embedded = $this->embedded($this->actingAs($user)->get("/server/{$server->uuidShort}"));
        $this->assertArrayNotHasKey("/api/client/servers/{$server->uuid}/websocket", $embedded);
    }

    #[TestWith(['schedules', 'schedules?include%5B%5D=tasks', Permission::ACTION_SCHEDULE_READ])]
    #[TestWith(['backups', 'backups?page=1', Permission::ACTION_BACKUP_READ])]
    #[TestWith(['schedules', 'schedules?include%5B%5D=tasks', null])]
    #[TestWith(['backups', 'backups?page=1', null])]
    public function test_embedded_server_lists_respect_the_screen_and_permission(string $screen, string $endpoint, ?string $permission): void
    {
        [$user, $server] = $this->generateTestAccount([$permission ?? Permission::ACTION_FILE_READ]);
        $uri = "/api/client/servers/{$server->uuid}/{$endpoint}";
        $embedded = $this->embedded($this->actingAs($user)->get("/server/{$server->uuidShort}/{$screen}"));
        if ($permission === null) {
            $this->assertArrayNotHasKey($uri, $embedded);

            return;
        }

        $this->assertArrayHasKey($uri, $embedded);
        $this->assertMatchesApi($user, [$uri => $embedded[$uri]]);
    }

    public function test_files_page_embeds_a_small_authorized_listing_and_filters_the_recycle_bin(): void
    {
        [$user, $server] = $this->generateTestAccount([Permission::ACTION_FILE_READ]);
        $repository = $this->mock(DaemonFileRepository::class);
        $repository->shouldReceive('setServer')->andReturnSelf();
        $repository->shouldReceive('getDirectory')->once()->with('/', 0.035)
            ->andReturn([['name' => 'welcome.txt'], ['name' => '.recycle-bin']]);

        DB::enableQueryLog();
        $embedded = $this->embedded($this->actingAs($user)->get("/server/{$server->uuidShort}/files"));
        $bindings = array_filter(DB::getQueryLog(), fn ($query) => preg_match('/from [`"]?servers[`"]? where [`"]?uuid(Short)?[`"]? =/i', $query['query']));
        DB::disableQueryLog();
        $this->assertCount(1, $bindings);
        $listing = json_decode($embedded["/api/client/servers/{$server->uuidShort}/files/list?directory=%2F"], true);
        $this->assertCount(1, $listing['data']);
        $this->assertSame('welcome.txt', $listing['data'][0]['attributes']['name']);
    }

    public function test_files_page_skips_agent_without_list_permission(): void
    {
        [$user, $server] = $this->generateTestAccount([Permission::ACTION_WEBSOCKET_CONNECT]);
        $this->mock(DaemonFileRepository::class)->shouldNotReceive('getDirectory');
        $embedded = $this->embedded($this->actingAs($user)->get("/server/{$server->uuidShort}/files"));
        $this->assertArrayNotHasKey("/api/client/servers/{$server->uuidShort}/files/list?directory=%2F", $embedded);
    }

    public function test_large_directories_are_left_to_the_regular_api(): void
    {
        [$user, $server] = $this->generateTestAccount();
        $repository = $this->mock(DaemonFileRepository::class);
        $repository->shouldReceive('setServer')->andReturnSelf();
        $items = array_fill(0, 101, ['name' => 'file.txt']);
        $repository->shouldReceive('getDirectory')->once()->with('/', 0.035)->andReturn($items);
        $repository->shouldReceive('getDirectory')->once()->with('/')->andReturn($items);
        $uri = "/api/client/servers/{$server->uuidShort}/files/list?directory=%2F";
        $embedded = $this->embedded($this->actingAs($user)->get("/server/{$server->uuidShort}/files"));
        $this->assertArrayNotHasKey($uri, $embedded);
        $this->getJson($uri)->assertOk()->assertJsonCount(101, 'data');
    }

    public function test_files_page_still_embeds_server_and_alerts_when_agent_times_out(): void
    {
        [$user, $server] = $this->generateTestAccount();

        $repository = $this->mock(DaemonFileRepository::class);
        $repository->shouldReceive('setServer')->andReturnSelf();
        $repository->shouldReceive('getDirectory')->once()->with('/', 0.035)->andThrow(new \RuntimeException('timeout'));
        $embedded = $this->apiOnly($this->embedded($this->actingAs($user)->get("/server/{$server->uuidShort}/files")));

        $websocket = "/api/client/servers/{$server->uuid}/websocket";
        $this->assertSame([
            "/api/client/servers/{$server->uuidShort}?include=allocations,variables,category",
            '/api/client/alerts?placement=server&server='.$server->uuid,
            $websocket,
            '/api/client/extensions',
            '/api/client/notifications?unread=0&page=1',
        ], array_keys($embedded));
        // Tokens are signed per request, so compare its shape; everything else byte for byte.
        $this->assertNotEmpty(json_decode($embedded[$websocket], true)['data']['token']);
        unset($embedded[$websocket]);
        $this->assertMatchesApi($user, $embedded);
    }

    public function test_servers_the_user_cannot_access_are_not_embedded(): void
    {
        $user = User::factory()->create();
        $server = $this->createServerModel();

        $embedded = $this->embedded($this->actingAs($user)->get("/server/{$server->uuidShort}"));

        $this->assertArrayNotHasKey("/api/client/servers/{$server->uuidShort}?include=allocations,variables,category", $embedded);
        $this->assertStringNotContainsString($server->uuid, json_encode($embedded));
    }

    public function test_guests_get_translations_only_and_unrelated_pages_get_nothing(): void
    {
        $embedded = $this->embedded($this->get('/auth/login'));
        $this->assertSame(['/locales/locale.json?locale=en&namespace=strings%2Croutes%2Cauth%2Cdashboard%2Faccount%2Cserver%2Fusers'], array_keys($embedded));

        $this->assertSame([], $this->embedded($this->actingAs(User::factory()->create())->get('/status/abcdef12')));
    }

    public function test_translations_match_the_translation_endpoint_for_the_users_language(): void
    {
        [$user, $server] = $this->generateTestAccount();
        $user->update(['language' => 'de']);

        $embedded = $this->embedded($this->actingAs($user)->get("/server/{$server->uuidShort}/files"));
        $uri = array_key_first($embedded);

        $this->assertStringStartsWith('/locales/locale.json?locale=de%2Ben&namespace=strings%2Croutes%2Cdashboard%2Faccount', $uri);
        $this->assertStringContainsString('server%2Ffiles', $uri);
        $this->assertSame(
            $this->getJson($uri)->assertOk()->json(),
            json_decode($embedded[$uri], true),
        );
    }

    public function test_automatic_language_uses_the_resolved_locale(): void
    {
        [$user] = $this->generateTestAccount();
        $user->update(['language' => 'geo']);
        $this->mock(GeoIPService::class)->shouldReceive('getCountryInfo')->andReturn(['country' => 'Germany', 'code' => 'DE']);

        $this->assertStringStartsWith('/locales/locale.json?locale=de%2Ben&', array_key_first($this->embedded($this->actingAs($user)->get('/'))));
    }

    public function test_embedded_requests_leave_the_default_auth_guard_alone(): void
    {
        [$user] = $this->generateTestAccount();
        $guard = auth()->getDefaultDriver();

        $this->assertNotEmpty($this->apiOnly($this->embedded($this->actingAs($user)->get('/'))));

        $this->assertSame($guard, auth()->getDefaultDriver());
    }

    public function test_flash_messages_and_the_page_request_survive_the_embedded_requests(): void
    {
        [$user] = $this->generateTestAccount();

        $html = $this->actingAs($user)
            ->withSession(['error' => 'Something broke', '_flash' => ['old' => [], 'new' => ['error']]])
            ->get('/account?tab=security')
            ->assertOk()
            ->getContent();

        // The flash script renders right after the embedded responses, from the page's own session.
        $this->assertStringContainsString('error: "Something broke"', $html);
        $this->assertStringContainsString('reviactyl-initial-responses', $html);
    }

    public function test_page_data_returns_what_a_page_requests_in_one_response(): void
    {
        [$user, $server] = $this->generateTestAccount();

        $data = $this->actingAs($user)
            ->getJson('/api/client/page-data?path='.rawurlencode("/server/{$server->uuidShort}/files"))
            ->assertOk()
            ->assertJsonPath('object', 'page_data')
            ->json('data');

        $websocket = "/api/client/servers/{$server->uuid}/websocket";
        $this->assertArrayHasKey($websocket, $data);
        $this->assertNotEmpty(json_decode($data[$websocket], true)['data']['token']);
        unset($data[$websocket]);
        $this->assertNotEmpty(array_filter(array_keys($data), fn (string $uri) => str_starts_with($uri, '/locales/')));
        $this->assertMatchesApi($user, $this->apiOnly($data));
        $this->assertCount(4, $this->apiOnly($data));
    }

    public function test_page_data_validates_the_path_and_hides_other_servers(): void
    {
        $user = User::factory()->create();
        $other = $this->createServerModel();

        $this->actingAs($user)->getJson('/api/client/page-data')->assertStatus(422);
        $this->actingAs($user)->getJson('/api/client/page-data?path=https://evil.test/')->assertStatus(422);
        $data = $this->actingAs($user)->getJson('/api/client/page-data?path=/server/'.$other->uuidShort)->assertOk()->json('data');

        $this->assertStringNotContainsString($other->uuid, json_encode($data));
    }
}
