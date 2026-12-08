<?php

namespace Tests\Integration\Http;

use App\Exceptions\Http\Connection\DaemonConnectionException;
use App\Repositories\Agent\DaemonServerRepository;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use Mockery;

class PublicServerStatusTest extends HttpTestCase
{
    public function test_unreachable_agent_returns_unavailable_without_measured_usage(): void
    {
        $server = $this->createServerModel();
        $repository = Mockery::mock(DaemonServerRepository::class);
        $this->app->instance(DaemonServerRepository::class, $repository);
        $repository->expects('setServer')->with(Mockery::on(fn ($value) => $value->id === $server->id))->andReturnSelf();
        $repository->expects('getDetails')->andThrow(new DaemonConnectionException(
            new ConnectException('Connection refused', new Request('GET', 'http://agent.test'))
        ));

        $this->getJson("/api/public/servers/{$server->uuid}")
            ->assertOk()
            ->assertJsonPath('name', $server->name)
            ->assertJsonPath('status', 'unavailable')
            ->assertJsonPath('utilization', null);
    }

    public function test_agent_confirmed_offline_preserves_measured_usage(): void
    {
        $server = $this->createServerModel();
        $utilization = ['memory_bytes' => 0, 'cpu_absolute' => 0, 'disk_bytes' => 1048576];
        $repository = Mockery::mock(DaemonServerRepository::class);
        $this->app->instance(DaemonServerRepository::class, $repository);
        $repository->expects('setServer')->with(Mockery::on(fn ($value) => $value->id === $server->id))->andReturnSelf();
        $repository->expects('getDetails')->andReturn(['state' => 'offline', 'utilization' => $utilization]);

        $this->getJson("/api/public/servers/{$server->uuidShort}")
            ->assertOk()
            ->assertJsonPath('status', 'offline')
            ->assertJsonPath('utilization', $utilization);
    }
}
