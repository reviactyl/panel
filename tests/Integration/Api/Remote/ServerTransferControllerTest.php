<?php

namespace Tests\Integration\Api\Remote;

use App\Exceptions\Http\Connection\DaemonConnectionException;
use App\Models\Allocation;
use App\Models\Location;
use App\Models\Node;
use App\Models\ServerTransfer;
use App\Repositories\Agent\DaemonServerRepository;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Integration\IntegrationTestCase;

class ServerTransferControllerTest extends IntegrationTestCase
{
    protected ServerTransfer $transfer;

    protected function setup(): void
    {
        parent::setUp();

        $server = $this->createServerModel();

        $new = Node::factory()
            ->for(Location::factory())
            ->has(Allocation::factory())
            ->create();

        $this->transfer = ServerTransfer::factory()->for($server)->create([
            'old_allocation' => $server->allocation_id,
            'new_allocation' => $new->allocations->first()->id,
            'new_node' => $new->id,
            'old_node' => $server->node_id,
        ]);
    }

    #[TestWith([true], 'old node online')]
    #[TestWith([false], 'old node offline')]
    public function test_success_status_update_can_be_sent_from_new_node(bool $oldNodeOnline): void
    {
        $server = $this->transfer->server;
        $newNode = $this->transfer->newNode;
        $agent = $this->mock(DaemonServerRepository::class);
        $agent->expects('setServer')->with(\Mockery::on(fn ($value) => $value->is($server)))->andReturnSelf();
        $agent->expects('setNode')->with(\Mockery::on(fn ($node) => $node->is($this->transfer->oldNode)))->andReturnSelf();
        $delete = $agent->expects('delete');
        if (! $oldNodeOnline) {
            $delete->andThrow(new DaemonConnectionException(
                new ConnectException('Connection refused', new Request('DELETE', "/api/servers/$server->uuid"))
            ));
        }

        $this
            ->withHeader('Authorization', "Bearer $newNode->daemon_token_id.".$newNode->getDecryptedKey())
            ->postJson("/api/remote/servers/{$server->uuid}/transfer/success")
            ->assertNoContent();

        $this->assertTrue($this->transfer->refresh()->successful);
        $this->assertSame($newNode->id, $server->refresh()->node_id);
        $this->assertSame($this->transfer->new_allocation, $server->allocation_id);
        $this->assertNull(Allocation::findOrFail($this->transfer->old_allocation)->server_id);
    }

    public function test_failure_status_update_can_be_sent_from_old_node(): void
    {
        $server = $this->transfer->server;
        $oldNode = $this->transfer->oldNode;

        $this->withHeader('Authorization', "Bearer $oldNode->daemon_token_id.".$oldNode->getDecryptedKey())
            ->postJson("/api/remote/servers/{$server->uuid}/transfer/failure")
            ->assertNoContent();

        $this->assertFalse($this->transfer->refresh()->successful);
    }

    public function test_failure_status_update_can_be_sent_from_new_node(): void
    {
        $server = $this->transfer->server;
        $newNode = $this->transfer->newNode;

        $this->withHeader('Authorization', "Bearer $newNode->daemon_token_id.".$newNode->getDecryptedKey())
            ->postJson("/api/remote/servers/{$server->uuid}/transfer/failure")
            ->assertNoContent();

        $this->assertFalse($this->transfer->refresh()->successful);
    }

    public function test_success_status_update_cannot_be_sent_from_old_node(): void
    {
        $server = $this->transfer->server;
        $oldNode = $this->transfer->oldNode;

        $this->withHeader('Authorization', "Bearer $oldNode->daemon_token_id.".$oldNode->getDecryptedKey())
            ->postJson("/api/remote/servers/{$server->uuid}/transfer/success")
            ->assertForbidden()
            ->assertJsonPath('errors.0.code', 'HttpForbiddenException')
            ->assertJsonPath('errors.0.detail', 'Requesting node does not have permission to access this server.');

        $this->assertNull($this->transfer->refresh()->successful);
    }

    public function test_success_status_update_cannot_be_sent_from_unauthorized_node(): void
    {
        $server = $this->transfer->server;
        $node = Node::factory()->for(Location::factory())->create();

        $this->withHeader('Authorization', "Bearer $node->daemon_token_id.".$node->getDecryptedKey())
            ->postJson("/api/remote/servers/$server->uuid/transfer/success")
            ->assertForbidden()
            ->assertJsonPath('errors.0.code', 'HttpForbiddenException')
            ->assertJsonPath('errors.0.detail', 'Requesting node does not have permission to access this server.');

        $this->assertNull($this->transfer->refresh()->successful);
    }

    public function test_failure_status_update_cannot_be_sent_from_unauthorized_node(): void
    {
        $server = $this->transfer->server;
        $node = Node::factory()->for(Location::factory())->create();

        $this->withHeader('Authorization', "Bearer $node->daemon_token_id.".$node->getDecryptedKey())
            ->postJson("/api/remote/servers/$server->uuid/transfer/failure")->assertForbidden()
            ->assertJsonPath('errors.0.code', 'HttpForbiddenException')
            ->assertJsonPath('errors.0.detail', 'Requesting node does not have permission to access this server.');

        $this->assertNull($this->transfer->refresh()->successful);
    }
}
