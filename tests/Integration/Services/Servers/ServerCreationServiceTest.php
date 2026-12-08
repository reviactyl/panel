<?php

namespace Tests\Integration\Services\Servers;

use App\Exceptions\DisplayException;
use App\Exceptions\Http\Connection\DaemonConnectionException;
use App\Models\Allocation;
use App\Models\Egg;
use App\Models\Location;
use App\Models\Node;
use App\Models\Objects\DeploymentObject;
use App\Models\Server;
use App\Models\User;
use App\Repositories\Agent\DaemonServerRepository;
use App\Services\Servers\ServerCreationService;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Validation\ValidationException;
use Mockery\MockInterface;
use Tests\Integration\IntegrationTestCase;

class ServerCreationServiceTest extends IntegrationTestCase
{
    use WithFaker;

    protected MockInterface $daemonServerRepository;

    protected Egg $bungeecord;

    /**
     * Stub the calls to Agent so that we don't actually hit those API endpoints.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // ensure that we have an egg to work with that has variables, but also make sure to delete it so that it doesn't interfere with any other tests that might be relying on the default eggs created by the seeder. We just need the egg and variables to exist at the time of server creation, after that point we can remove it from the database since the service clones the egg and variables when creating the server.
        $server = $this->createServerModel();
        $this->bungeecord = $server->egg;
        $server->delete();

        $this->daemonServerRepository = \Mockery::mock(DaemonServerRepository::class);
        $this->swap(DaemonServerRepository::class, $this->daemonServerRepository);
    }

    /**
     * Test that a server can be created when a deployment object is provided to the service.
     *
     * This doesn't really do anything super complicated, we'll rely on other more specific
     * tests to cover that the logic being used does indeed find suitable nodes and ports. For
     * this test we just care that it is recognized and passed off to those functions.
     */
    public function test_server_is_created_with_deployment_object()
    {
        /** @var User $user */
        $user = User::factory()->create();

        /** @var Location $location */
        $location = Location::factory()->create();

        /** @var Node $node */
        $node = Node::factory()->create([
            'location_id' => $location->id,
        ]);

        /** @var Allocation[]|Collection $allocations */
        $allocations = Allocation::factory()->times(5)->create([
            'node_id' => $node->id,
        ]);

        $deployment = (new DeploymentObject())->setDedicated(true)->setLocations([$node->location_id])->setPorts([
            $allocations[0]->port,
        ]);

        $egg = $this->cloneEggAndVariables($this->bungeecord);
        // We want to make sure that the validator service runs as an admin, and not as a regular
        // user when saving variables.
        $egg->variables()->first()->update([
            'user_editable' => false,
        ]);

        $data = [
            'name' => $this->faker->name,
            'description' => $this->faker->sentence,
            'owner_id' => $user->id,
            'memory' => 256,
            'swap' => 128,
            'disk' => 100,
            'io' => 500,
            'cpu' => 0,
            'startup' => 'java server2.jar',
            'image' => 'java:8',
            'egg_id' => $egg->id,
            'allocation_additional' => [
                $allocations[4]->id,
            ],
            'environment' => [
                'BUNGEE_VERSION' => '123',
                'SERVER_JARFILE' => 'server2.jar',
            ],
            'start_on_completion' => true,
        ];

        $this->daemonServerRepository->expects('setServer->create')->with(true)->andReturnUndefined();

        try {
            $this->getService()->handle(array_merge($data, [
                'environment' => [
                    'BUNGEE_VERSION' => '',
                    'SERVER_JARFILE' => 'server2.jar',
                ],
            ]), $deployment);

            $this->fail('This execution pathway should not be reached.');
        } catch (ValidationException $exception) {
            $this->assertCount(1, $exception->errors());
            $this->assertArrayHasKey('environment.BUNGEE_VERSION', $exception->errors());
            $this->assertSame('The Bungeecord Version variable field is required.', $exception->errors()['environment.BUNGEE_VERSION'][0]);
        }

        $response = $this->getService()->handle($data, $deployment);

        $this->assertInstanceOf(Server::class, $response);
        $this->assertNotNull($response->uuid);
        $this->assertSame($response->uuidShort, substr($response->uuid, 0, 8));
        $this->assertSame($egg->id, $response->egg_id);
        $this->assertCount(2, $response->variables);
        $this->assertSame('123', $response->variables[0]->server_value);
        $this->assertSame('server2.jar', $response->variables[1]->server_value);

        foreach ($data as $key => $value) {
            if (in_array($key, ['allocation_additional', 'environment', 'start_on_completion'])) {
                continue;
            }

            $this->assertSame($value, $response->{$key}, "Failed asserting equality of '$key' in server response. Got: [{$response->{$key}}] Expected: [$value]");
        }

        $this->assertCount(2, $response->allocations);
        $this->assertSame($response->allocation_id, $response->allocations[0]->id);
        $this->assertSame($allocations[0]->id, $response->allocations[0]->id);
        $this->assertSame($allocations[4]->id, $response->allocations[1]->id);

        $this->assertFalse($response->isSuspended());
        $this->assertTrue($response->oom_disabled);
        $this->assertSame(0, $response->database_limit);
        $this->assertSame(0, $response->allocation_limit);
        $this->assertSame(0, $response->backup_limit);
    }

    /**
     * Test that a server is deleted from the Panel if Agent returns an error during the creation
     * process.
     */
    public function test_error_encountered_by_agent_causes_server_to_be_deleted()
    {
        /** @var User $user */
        $user = User::factory()->create();

        /** @var Location $location */
        $location = Location::factory()->create();

        /** @var Node $node */
        $node = Node::factory()->create([
            'location_id' => $location->id,
        ]);

        /** @var Allocation $allocation */
        $allocation = Allocation::factory()->create([
            'node_id' => $node->id,
        ]);

        $data = [
            'name' => $this->faker->name,
            'description' => $this->faker->sentence,
            'owner_id' => $user->id,
            'allocation_id' => $allocation->id,
            'node_id' => $allocation->node_id,
            'memory' => 256,
            'swap' => 128,
            'disk' => 100,
            'io' => 500,
            'cpu' => 0,
            'startup' => 'java server2.jar',
            'image' => 'java:8',
            'egg_id' => $this->bungeecord->id,
            'environment' => [
                'BUNGEE_VERSION' => '123',
                'SERVER_JARFILE' => 'server2.jar',
            ],
        ];

        $this->daemonServerRepository->expects('setServer->create')->andThrows(
            new DaemonConnectionException(
                new BadResponseException('Bad request', new Request('POST', '/create'), new Response(500))
            )
        );

        $this->daemonServerRepository->expects('setServer->delete')->andReturnUndefined();

        $this->expectException(DaemonConnectionException::class);

        $this->getService()->handle($data);

        $this->assertDatabaseMissing('servers', ['owner_id' => $user->id]);
    }

    /**
     * Test that server creation rolls back when an additional allocation belongs to a
     * different node than the server being created.
     */
    public function test_creation_fails_when_additional_allocation_belongs_to_a_different_node()
    {
        /** @var User $user */
        $user = User::factory()->create();

        /** @var Location $location */
        $location = Location::factory()->create();

        /** @var Node[] $nodes */
        $nodes = Node::factory()->times(2)->create(['location_id' => $location->id]);

        /** @var Allocation $allocation */
        $allocation = Allocation::factory()->create(['node_id' => $nodes[0]->id]);

        /** @var Allocation $foreign */
        $foreign = Allocation::factory()->create(['node_id' => $nodes[1]->id]);

        $this->daemonServerRepository->allows('setServer->create')->never();

        try {
            $this->getService()->handle($this->buildServerData($user, $allocation, [
                'allocation_additional' => [$foreign->id],
            ]));

            $this->fail('This execution pathway should not be reached.');
        } catch (DisplayException $exception) {
            $this->assertSame(trans('exceptions.allocations.invalid_or_assigned'), $exception->getMessage());
        }

        $this->assertDatabaseMissing('servers', ['owner_id' => $user->id]);
        $this->assertNull($allocation->fresh()->server_id);
        $this->assertNull($foreign->fresh()->server_id);
    }

    /**
     * Test that server creation rolls back when one of the selected allocations has been
     * assigned to another server between validation and creation.
     */
    public function test_creation_fails_when_allocation_is_already_assigned()
    {
        /** @var User $user */
        $user = User::factory()->create();

        /** @var Location $location */
        $location = Location::factory()->create();

        /** @var Node $node */
        $node = Node::factory()->create(['location_id' => $location->id]);

        /** @var Allocation $allocation */
        $allocation = Allocation::factory()->create(['node_id' => $node->id]);

        /** @var Allocation $additional */
        $additional = Allocation::factory()->create(['node_id' => $node->id]);

        /** @var Server $existing */
        $existing = $this->createServerModel(['node_id' => $node->id]);
        $additional->update(['server_id' => $existing->id]);

        $this->daemonServerRepository->allows('setServer->create')->never();

        try {
            $this->getService()->handle($this->buildServerData($user, $allocation, [
                'allocation_additional' => [$additional->id],
            ]));

            $this->fail('This execution pathway should not be reached.');
        } catch (DisplayException) {
            // expected
        }

        $this->assertDatabaseMissing('servers', ['owner_id' => $user->id]);
        $this->assertNull($allocation->fresh()->server_id);
        $this->assertSame($existing->id, $additional->fresh()->server_id);
    }

    private function buildServerData(User $user, Allocation $allocation, array $merge = []): array
    {
        return array_merge([
            'name' => $this->faker->name,
            'description' => $this->faker->sentence,
            'owner_id' => $user->id,
            'allocation_id' => $allocation->id,
            'node_id' => $allocation->node_id,
            'memory' => 256,
            'swap' => 128,
            'disk' => 100,
            'io' => 500,
            'cpu' => 0,
            'startup' => 'java server2.jar',
            'image' => 'java:8',
            'egg_id' => $this->bungeecord->id,
            'environment' => [
                'BUNGEE_VERSION' => '123',
                'SERVER_JARFILE' => 'server2.jar',
            ],
        ], $merge);
    }

    private function getService(): ServerCreationService
    {
        return $this->app->make(ServerCreationService::class);
    }
}
