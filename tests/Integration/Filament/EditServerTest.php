<?php

namespace Tests\Integration\Filament;

use App\Filament\Resources\Servers\Pages\EditServer;
use App\Filament\Resources\Servers\RelationManagers\MountsRelationManager;
use App\Filament\Resources\Servers\Schemas\EditServerForm;
use App\Filament\Resources\Servers\ServerResource;
use App\Models\Allocation;
use App\Models\Mount;
use App\Models\Node;
use App\Models\Role;
use App\Models\Server;
use App\Models\ServerVariable;
use App\Models\User;
use App\Repositories\Agent\DaemonTransferRepository;
use App\Services\Servers\ReinstallServerService;
use App\Services\Servers\SuspensionService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Tests\Integration\IntegrationTestCase;

class EditServerTest extends IntegrationTestCase
{
    public static function serverActionPermissions(): array
    {
        return [
            'viewer' => [['servers.read'], false, false],
            'deleter' => [['servers.read', 'servers.delete'], false, false],
            'editor' => [['servers.read', 'servers.update'], false, true],
            'root administrator' => [[], true, true],
        ];
    }

    #[DataProvider('serverActionPermissions')]
    public function test_header_state_actions_require_record_edit_permission(array $permissions, bool $root, bool $authorized): void
    {
        $server = $this->createServerModel();
        $user = User::factory()->create(['root_admin' => $root]);
        if ($permissions !== []) {
            $user->roles()->attach(Role::factory()->create(['permissions' => $permissions]));
        }
        $this->actingAs($user);
        $page = new EditServer();
        $page->record = $server;
        $actions = (new ReflectionMethod(EditServer::class, 'getHeaderActions'))->invoke($page);

        foreach ($actions as $action) {
            if (in_array($action->getName(), ['toggle_install_status', 'suspend', 'reinstall'], true)) {
                $this->assertSame($authorized, $action->isAuthorized(), $action->getName());
            }
        }
    }

    public function test_repeated_install_toggles_refresh_the_same_page_and_reinstall_availability(): void
    {
        $server = $this->createServerModel(['status' => null]);
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        $page = Livewire::test(EditServer::class, ['record' => $server->id])->instance();

        $this->assertFalse($page->getAction('reinstall')->isDisabled());
        $page->getAction('toggle_install_status')->call();
        $this->assertSame(Server::STATUS_INSTALLING, $page->getRecord()->status);
        $this->assertSame(Server::STATUS_INSTALLING, $server->fresh()->status);
        $this->assertTrue($page->getAction('reinstall')->isDisabled());

        $page->getAction('toggle_install_status')->call();
        $this->assertNull($page->getRecord()->status);
        $this->assertNull($server->fresh()->status);
        $this->assertFalse($page->getAction('reinstall')->isDisabled());
    }

    public function test_suspension_refreshes_the_same_page_label_icon_and_color(): void
    {
        $server = $this->createServerModel(['status' => null]);
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        $service = $this->mock(SuspensionService::class);
        $service->expects('toggle')->withArgs(function (Server $record, string $action) use ($server): bool {
            $this->assertTrue($record->is($server));
            $this->assertSame(SuspensionService::ACTION_SUSPEND, $action);
            $record->fresh()->update(['status' => Server::STATUS_SUSPENDED]);

            return true;
        });
        $service->expects('toggle')->withArgs(function (Server $record, string $action) use ($server): bool {
            $this->assertTrue($record->is($server));
            $this->assertSame(SuspensionService::ACTION_UNSUSPEND, $action);
            $record->fresh()->update(['status' => null]);

            return true;
        });
        $page = Livewire::test(EditServer::class, ['record' => $server->id])->instance();
        $action = $page->getAction('suspend');
        $action->call();
        $this->assertTrue($page->getRecord()->isSuspended());
        $this->assertSame(trans('admin/server.actions.unsuspend'), $action->getLabel());
        $this->assertSame('heroicon-o-play', $action->getIcon());
        $this->assertSame('success', $action->getColor());

        $action->call();
        $this->assertFalse($page->getRecord()->isSuspended());
        $this->assertSame(trans('admin/server.actions.suspend'), $action->getLabel());
        $this->assertSame('heroicon-o-pause', $action->getIcon());
        $this->assertSame('warning', $action->getColor());
    }

    public function test_reinstall_refreshes_the_same_page_and_disables_reinstall(): void
    {
        $server = $this->createServerModel(['status' => null]);
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        $this->mock(ReinstallServerService::class)->expects('handle')
            ->withArgs(function (Server $record) use ($server): bool {
                $this->assertTrue($record->is($server));
                $record->fresh()->update(['status' => Server::STATUS_INSTALLING, 'is_reinstalling' => true]);

                return true;
            })->andReturn($server->fresh());
        $page = Livewire::test(EditServer::class, ['record' => $server->id])->instance();
        $page->getAction('reinstall')->call();

        $this->assertSame(Server::STATUS_INSTALLING, $page->getRecord()->status);
        $this->assertTrue($page->getRecord()->is_reinstalling);
        $this->assertTrue($page->getAction('reinstall')->isDisabled());
    }

    public static function stuckReinstallActions(): array
    {
        return [
            'header ordinary' => [false, Server::STATUS_INSTALLING],
            'form ordinary' => [true, Server::STATUS_INSTALLING],
            'header unsuspended' => [false, null],
            'form unsuspended' => [true, null],
            'header suspended' => [false, Server::STATUS_SUSPENDED],
            'form suspended' => [true, Server::STATUS_SUSPENDED],
        ];
    }

    #[DataProvider('stuckReinstallActions')]
    public function test_admin_can_recover_stuck_reinstall_without_clearing_suspension(bool $formAction, ?string $status): void
    {
        $server = $this->createServerModel(['status' => $status, 'is_reinstalling' => true]);
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        if ($formAction) {
            (new ReflectionMethod(EditServerForm::class, 'toggleInstall'))->invoke(null, $server);
        } else {
            Livewire::test(EditServer::class, ['record' => $server->id])
                ->callAction('toggle_install_status');
        }

        $server->refresh();
        $this->assertFalse($server->is_reinstalling);
        $this->assertTrue($server->isInstalled());
        $this->assertSame($status === Server::STATUS_SUSPENDED ? $status : null, $server->status);
        $server->validateTransferState();
        if (! $server->isSuspended()) {
            $server->validateCurrentState();
        }
    }

    public function test_admin_can_attach_and_detach_eligible_server_mounts(): void
    {
        $server = $this->createServerModel();
        $otherServer = $this->createServerModel();
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $mounts = [];
        foreach (['eligible', 'wrong-node', 'wrong-egg', 'unassigned'] as $name) {
            $mount = new Mount([
                'name' => $name,
                'source' => '/tmp/'.$name,
                'target' => '/mnt/'.$name,
                'read_only' => true,
                'user_mountable' => false,
            ]);
            $mount->forceFill(['uuid' => Str::uuid()->toString()])->saveOrFail();
            if ($name !== 'unassigned') {
                $mount->nodes()->attach($name === 'wrong-node' ? $otherServer->node_id : $server->node_id);
                $mount->eggs()->attach($name === 'wrong-egg' ? $this->cloneEggAndVariables($server->egg)->id : $server->egg_id);
            }
            $mounts[$name] = $mount;
        }

        $this->assertContains(MountsRelationManager::class, ServerResource::getRelations());
        $component = Livewire::test(MountsRelationManager::class, [
            'ownerRecord' => $server,
            'pageClass' => EditServer::class,
        ])->assertSuccessful();

        foreach (['wrong-node', 'wrong-egg', 'unassigned'] as $name) {
            $component->callAction(TestAction::make('attach')->table(), ['recordId' => $mounts[$name]->id]);
            $this->assertDatabaseMissing('mount_server', ['server_id' => $server->id, 'mount_id' => $mounts[$name]->id]);
            $component->unmountAction();
        }

        $component->callAction(TestAction::make('attach')->table(), ['recordId' => $mounts['eligible']->id])
            ->assertHasNoActionErrors()
            ->assertCanSeeTableRecords([$mounts['eligible']]);
        $this->assertDatabaseHas('mount_server', ['server_id' => $server->id, 'mount_id' => $mounts['eligible']->id]);
        $this->assertCount(0, $otherServer->mounts);

        $mounts['eligible']->nodes()->detach();
        $component->callAction(TestAction::make('detach')->table($mounts['eligible']))
            ->assertHasNoActionErrors();
        $this->assertDatabaseMissing('mount_server', ['server_id' => $server->id, 'mount_id' => $mounts['eligible']->id]);
    }

    #[DataProvider('startupValues')]
    public function test_form_loads_saved_startup_values_for_the_current_server(?string $value): void
    {
        $server = $this->createServerModel();
        $otherServer = $this->createServerModel(['egg_id' => $server->egg_id]);
        $variable = $server->egg->variables->first();

        ServerVariable::query()->create([
            'server_id' => $otherServer->id,
            'variable_id' => $variable->id,
            'variable_value' => 'other-server-value',
        ]);

        if ($value !== null) {
            ServerVariable::query()->create([
                'server_id' => $server->id,
                'variable_id' => $variable->id,
                'variable_value' => $value,
            ]);
        }

        $this->actingAs(User::factory()->create(['root_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(EditServer::class, ['record' => $server->id])
            ->assertSuccessful()
            ->assertSet('data.environment.'.$variable->env_variable, $value ?? $variable->default_value);
    }

    public static function startupValues(): array
    {
        return [
            'custom value' => ['saved-custom-value'],
            'empty value' => [''],
            'zero value' => ['0'],
            'missing value' => [null],
        ];
    }

    public function test_transfer_claims_all_selected_allocations_before_notifying_the_agent(): void
    {
        $server = $this->createServerModel(['status' => null]);
        $node = Node::factory()->create(['location_id' => $server->node->location_id]);
        $primary = Allocation::factory()->create(['node_id' => $node->id]);
        $additional = Allocation::factory()->create(['node_id' => $node->id]);
        $repository = $this->mock(DaemonTransferRepository::class);
        $repository->expects('setServer')->with($server)->andReturnSelf();
        $repository->expects('notify')->withArgs(function (Node $target) use ($server, $node, $primary, $additional): bool {
            $this->assertSame($node->id, $target->id);
            $this->assertSame($server->id, $primary->fresh()->server_id);
            $this->assertSame($server->id, $additional->fresh()->server_id);

            return true;
        });

        (new ReflectionMethod(EditServerForm::class, 'transfer'))->invoke(null, $server, [
            'node_id' => $node->id,
            'allocation_id' => $primary->id,
            'allocation_additional' => [$additional->id],
        ]);

        $this->assertDatabaseHas('server_transfers', [
            'server_id' => $server->id,
            'new_node' => $node->id,
            'new_allocation' => $primary->id,
        ]);
    }

    public function test_transfer_rolls_back_when_a_selected_allocation_is_unavailable(): void
    {
        $server = $this->createServerModel(['status' => null]);
        $node = Node::factory()->create(['location_id' => $server->node->location_id]);
        $free = Allocation::factory()->create(['node_id' => $node->id]);
        $foreign = Allocation::factory()->create(['node_id' => $server->node_id]);
        $existing = $this->createServerModel(['node_id' => $node->id]);
        $repository = $this->mock(DaemonTransferRepository::class);
        $repository->shouldNotReceive('setServer', 'notify');

        foreach ([$foreign->id, $existing->allocation_id] as $unavailable) {
            (new ReflectionMethod(EditServerForm::class, 'transfer'))->invoke(null, $server, [
                'node_id' => $node->id,
                'allocation_id' => $unavailable,
                'allocation_additional' => [$free->id],
            ]);

            Notification::assertNotified(trans('exceptions.allocations.invalid_or_assigned'));
            $this->assertDatabaseMissing('server_transfers', ['server_id' => $server->id]);
            $this->assertNull($free->fresh()->server_id);
        }

        $this->assertNull($foreign->fresh()->server_id);
        $this->assertSame($existing->id, $existing->allocation->fresh()->server_id);
    }
}
