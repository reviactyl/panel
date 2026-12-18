<?php

namespace Tests\Integration\Filament;

use App\Filament\Resources\Nodes\Pages\EditNode;
use App\Filament\Resources\Nodes\RelationManagers\ServersRelationManager as NodeServersRelationManager;
use App\Filament\Resources\Servers\Pages\CreateServer;
use App\Filament\Resources\Servers\Pages\EditServer;
use App\Filament\Resources\Servers\Pages\ListServers;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\RelationManagers\ServersRelationManager as UserServersRelationManager;
use App\Models\Allocation;
use App\Models\Node;
use App\Models\User;
use App\Repositories\Agent\DaemonServerStatusRepository;
use App\Services\Servers\ServerConfigurationStructureService;
use App\Transformers\Api\Application\AllocationTransformer as ApplicationAllocationTransformer;
use App\Transformers\Api\Client\AllocationTransformer as ClientAllocationTransformer;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Integration\IntegrationTestCase;

class AllocationLabelsTest extends IntegrationTestCase
{
    public function test_transfer_allocation_selectors_format_ipv6_and_preserve_ipv4(): void
    {
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $server = $this->createServerModel();
        $node = Node::factory()->create(['location_id' => $server->node->location_id]);
        $ipv6 = Allocation::factory()->create(['node_id' => $node->id, 'ip' => '2001:db8::1', 'port' => 25565]);
        $ipv4 = Allocation::factory()->create(['node_id' => $node->id, 'ip' => '192.0.2.1', 'port' => 25566]);
        $options = [$ipv4->id => '192.0.2.1:25566', $ipv6->id => '[2001:db8::1]:25565'];

        Livewire::test(EditServer::class, ['record' => $server->id])
            ->mountAction(TestAction::make('transfer_server')->schemaComponent())
            ->fillForm(['node_id' => $node->id])
            ->assertFormFieldExists('allocation_id', fn (Select $field): bool => $field->getOptions() === $options)
            ->assertFormFieldExists('allocation_additional', fn (Select $field): bool => $field->getOptions() === $options);
    }

    #[DataProvider('allocationAddresses')]
    public function test_admin_allocation_labels_preserve_raw_api_and_agent_addresses(string $ip, ?string $alias, string $host): void
    {
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $server = $this->createServerModel();
        $allocation = $server->allocation;
        $allocation->update(['ip' => $ip, 'ip_alias' => $alias, 'port' => 25565]);
        $available = Allocation::factory()->create(['node_id' => $server->node_id, 'ip' => $ip, 'ip_alias' => $alias, 'port' => 25566]);

        Livewire::test(CreateServer::class)
            ->fillForm(['node_id' => $server->node_id])
            ->assertFormFieldExists('allocation_id', fn (Select $field): bool => $field->getOptions()[$available->id] === $host.':25566')
            ->assertFormFieldExists('allocation_additional', fn (Select $field): bool => $field->getOptions()[$available->id] === $host.':25566');

        Livewire::test(EditServer::class, ['record' => $server->id])
            ->assertFormFieldExists('allocation_id', fn (Select $field): bool => $field->getOptions()[$allocation->id] === $host.':25565')
            ->assertFormFieldExists('allocation_additional', fn (Select $field): bool => $field->getOptions()[$available->id] === $host.':25566');

        $statuses = $this->mock(DaemonServerStatusRepository::class);
        $statuses->shouldReceive('setNode')->andReturnSelf();
        $statuses->shouldReceive('getAllServerStatus')
            ->andThrow(new ConnectException('Connection refused', new Request('GET', '/api/servers')));

        Livewire::test(ListServers::class)
            ->assertTableColumnFormattedStateSet('status', trans('admin/server.status.offline'), $server)
            ->assertTableColumnFormattedStateSet('allocation', $host.':25565', $server)
            ->assertSee($host.':25565');
        Livewire::test(NodeServersRelationManager::class, ['ownerRecord' => $server->node, 'pageClass' => EditNode::class])
            ->assertTableColumnFormattedStateSet('allocation', $host.':25565', $server);
        Livewire::test(UserServersRelationManager::class, ['ownerRecord' => $server->user, 'pageClass' => EditUser::class])
            ->assertTableColumnFormattedStateSet('allocation', $host.':25565', $server);

        foreach ([ApplicationAllocationTransformer::class, ClientAllocationTransformer::class] as $transformer) {
            $data = app($transformer)->transform($allocation);
            $this->assertSame($ip, $data['ip']);
            $this->assertSame(25565, $data['port']);
            $this->assertSame($alias, $data['ip_alias'] ?? $data['alias'] ?? null);
        }

        $configuration = app(ServerConfigurationStructureService::class)->handle($server);
        $this->assertSame(['ip' => $ip, 'port' => 25565], $configuration['allocations']['default']);
        $this->assertSame([25565], $configuration['allocations']['mappings'][$ip]);
        $this->assertSame($ip, $allocation->fresh()->ip);
    }

    public static function allocationAddresses(): array
    {
        return [
            'IPv4' => ['192.0.2.1', null, '192.0.2.1'],
            'compressed IPv6' => ['2001:db8::1', null, '[2001:db8::1]'],
            'expanded IPv6' => ['2001:0db8:0000:0000:0000:0000:0000:0001', null, '[2001:0db8:0000:0000:0000:0000:0000:0001]'],
            'loopback IPv6' => ['::1', null, '[::1]'],
            'mapped IPv4' => ['::ffff:192.0.2.1', null, '[::ffff:192.0.2.1]'],
            'IPv6 with hostname alias' => ['2001:db8::1', 'game.example.com', '[2001:db8::1]'],
            'IPv4 with IPv6 alias' => ['192.0.2.1', '2001:db8::1', '192.0.2.1'],
        ];
    }
}
