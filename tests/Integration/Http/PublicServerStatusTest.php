<?php

namespace Tests\Integration\Http;

use App\Exceptions\Http\Connection\DaemonConnectionException;
use App\Models\Server;
use App\Repositories\Agent\DaemonServerRepository;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;

class PublicServerStatusTest extends HttpTestCase
{
    public static function administrativeStates(): array
    {
        return [
            'installing' => [Server::STATUS_INSTALLING, false, false, true],
            'install failed' => [Server::STATUS_INSTALL_FAILED, false, false, true],
            'reinstalling' => [null, true, false, true],
            'suspended' => [Server::STATUS_SUSPENDED, false, true, false],
            'suspended while reinstalling' => [Server::STATUS_SUSPENDED, true, true, true],
        ];
    }

    #[DataProvider('administrativeStates')]
    public function test_administrative_flags_are_available_without_contacting_agent(
        ?string $status,
        bool $reinstalling,
        bool $suspended,
        bool $installing,
    ): void {
        $server = $this->createServerModel(['status' => $status, 'is_reinstalling' => $reinstalling]);
        $repository = Mockery::mock(DaemonServerRepository::class);
        $this->app->instance(DaemonServerRepository::class, $repository);
        $repository->shouldNotReceive('setServer');
        $repository->shouldNotReceive('getDetails');

        $this->getJson("/api/public/servers/{$server->uuid}")
            ->assertOk()
            ->assertJsonPath('status', 'offline')
            ->assertJsonPath('is_suspended', $suspended)
            ->assertJsonPath('is_installing', $installing);
    }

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
