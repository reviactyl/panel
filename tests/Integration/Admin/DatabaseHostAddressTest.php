<?php

namespace Tests\Integration\Admin;

use App\Filament\Resources\DatabaseHost\Pages\CreateDatabaseHost;
use App\Filament\Resources\DatabaseHost\Pages\EditDatabaseHost;
use App\Models\DatabaseHost;
use App\Models\User;
use App\Services\Databases\Hosts\HostCreationService;
use App\Services\Databases\Hosts\HostUpdateService;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Livewire\Livewire;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Integration\IntegrationTestCase;

class DatabaseHostAddressTest extends IntegrationTestCase
{
    #[DataProvider('hosts')]
    public function test_admin_can_create_and_edit_hosts(string $address): void
    {
        $this->actingAs(User::factory()->create(['root_admin' => 1]));

        Livewire::test(CreateDatabaseHost::class)
            ->fillForm([
                'name' => 'address-test',
                'host' => $address,
                'port' => 3306,
                'username' => 'test_user',
                'password' => 'TestPassword123!',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $host = DatabaseHost::query()->where('name', 'address-test')->firstOrFail();
        $this->assertSame($address, $host->host);

        Livewire::test(EditDatabaseHost::class, ['record' => $host->getKey()])
            ->fillForm(['host' => '127.0.0.2'])
            ->call('save')
            ->assertHasNoFormErrors();

        Livewire::test(EditDatabaseHost::class, ['record' => $host->getKey()])
            ->fillForm(['host' => $address])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($address, $host->refresh()->host);
    }

    #[DataProvider('hosts')]
    public function test_host_services_keep_the_connection_check(string $address): void
    {
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('select')->with('SELECT 1 FROM dual')->twice()->andReturn([(object) ['1' => 1]]);
        $manager = Mockery::mock(DatabaseManager::class);
        $manager->shouldReceive('connection')->with('dynamic')->twice()->andReturn($connection);
        $this->app->instance(DatabaseManager::class, $manager);

        $host = app(HostCreationService::class)->handle([
            'name' => 'connection-test',
            'host' => $address,
            'port' => 3306,
            'username' => 'test_user',
            'password' => 'TestPassword123!',
        ]);

        app(HostUpdateService::class)->handle($host->id, ['host' => $address]);

        $this->assertSame($address, $host->refresh()->host);
        $this->assertSame($address, config('database.connections.dynamic.host'));
    }

    public static function hosts(): array
    {
        return [
            ['2001:db8::10'],
            ['127.0.0.1'],
            ['database.example.com'],
        ];
    }
}
