<?php

namespace Tests\Integration\Api\Client\Server;

use App\Models\Permission;
use App\Models\User;
use App\Services\Eggs\Sharing\EggExporterService;
use App\Services\Eggs\Sharing\EggUpdateImporterService;
use App\Services\Servers\StartupModificationService;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Integration\Api\Client\ClientApiIntegrationTestCase;
use Tests\Traits\Integration\UsesCommittedDatabase;

class DockerImageTest extends ClientApiIntegrationTestCase
{
    use UsesCommittedDatabase;

    #[DataProvider('eggUpdateModes')]
    public function test_retired_egg_image_can_be_replaced(bool $import): void
    {
        [$user, $server] = $this->generateTestAccount([Permission::ACTION_STARTUP_READ, Permission::ACTION_STARTUP_DOCKER_IMAGE]);
        $egg = $server->egg;
        $egg->update(['docker_images' => ['Old' => 'example:old', 'Next' => 'example:next']]);
        app(StartupModificationService::class)->setUserLevel(User::USER_LEVEL_ADMIN)
            ->handle($server, ['docker_image' => 'example:old']);
        $this->assertFalse($server->refresh()->image_is_custom);

        if ($import) {
            $export = json_decode(app(EggExporterService::class)->handle($egg->id), true);
            $export['docker_images'] = ['Next' => 'example:next'];
            app(EggUpdateImporterService::class)->handle($egg,
                UploadedFile::fake()->createWithContent('egg.json', json_encode($export)));
        } else {
            $egg->update(['docker_images' => ['Next' => 'example:next']]);
        }

        $this->actingAs($user)->getJson($this->link($server).'/startup')
            ->assertOk()->assertJsonPath('meta.docker_image_is_custom', false);
        $this->actingAs($user)->putJson($this->link($server).'/settings/docker-image', ['docker_image' => 'example:unlisted'])
            ->assertUnprocessable();
        $this->actingAs($user)->putJson($this->link($server).'/settings/docker-image', ['docker_image' => 'example:next'])
            ->assertNoContent();
        $this->assertSame('example:next', $server->refresh()->image);
        $this->assertFalse($server->image_is_custom);
    }

    public static function eggUpdateModes(): array
    {
        return ['edit' => [false], 'import' => [true]];
    }

    public function test_custom_image_remains_restricted_even_if_later_added_to_egg(): void
    {
        [$user, $server] = $this->generateTestAccount([Permission::ACTION_STARTUP_READ, Permission::ACTION_STARTUP_DOCKER_IMAGE]);
        app(StartupModificationService::class)->setUserLevel(User::USER_LEVEL_ADMIN)
            ->handle($server, ['docker_image' => 'example:pinned']);
        $server->refresh();
        $this->assertTrue($server->image_is_custom);
        $server->egg->update(['docker_images' => ['Pinned' => 'example:pinned', 'Next' => 'example:next']]);
        $server->update(['name' => 'Renamed server']);

        $this->actingAs($user)->getJson($this->link($server).'/startup')
            ->assertOk()->assertJsonPath('meta.docker_image_is_custom', true);
        $this->actingAs($user)->putJson($this->link($server).'/settings/docker-image', ['docker_image' => 'example:next'])
            ->assertBadRequest();
        $this->assertSame('example:pinned', $server->refresh()->image);
    }

    public function test_permission_is_required_to_replace_a_retired_image(): void
    {
        [$user, $server] = $this->generateTestAccount([Permission::ACTION_STARTUP_READ]);
        $server->egg->update(['docker_images' => ['Old' => $server->image, 'Next' => 'example:next']]);
        $server->forceFill(['image_is_custom' => false])->save();
        $server->egg->update(['docker_images' => ['Next' => 'example:next']]);

        $this->actingAs($user)->putJson($this->link($server).'/settings/docker-image', ['docker_image' => 'example:next'])
            ->assertForbidden();
    }

    public function test_egg_changes_reclassify_the_image_using_the_new_egg(): void
    {
        $server = $this->createServerModel();
        $server->load('egg');
        $egg = $this->cloneEggAndVariables($server->egg);
        $egg->update(['docker_images' => ['New' => 'example:new']]);
        $server->update(['egg_id' => $egg->id, 'image' => 'example:new']);
        $this->assertFalse($server->refresh()->image_is_custom);
        $other = $this->cloneEggAndVariables($egg);
        $other->update(['docker_images' => ['Other' => 'example:other']]);
        $server->load('egg');
        $server->update(['egg_id' => $other->id]);
        $this->assertTrue($server->refresh()->image_is_custom);
    }

    public function test_legacy_migration_preserves_unmatched_images_and_tracks_matching_selections(): void
    {
        $managed = $this->createServerModel(['image' => 'example:old']);
        $managed->egg->update(['docker_images' => ['Old' => 'example:old', 'Next' => 'example:next']]);
        $custom = $this->createServerModel(['image' => 'example:pinned']);
        $migration = require database_path('migrations/2026_12_08_000000_track_server_image_source.php');
        $migration->down();
        $migration->up();
        $this->assertFalse($managed->refresh()->image_is_custom);
        $this->assertTrue($custom->refresh()->image_is_custom);
        $managed->egg->update(['docker_images' => ['Next' => 'example:next']]);
        $managed->update(['name' => 'Renamed legacy server']);
        $this->assertFalse($managed->refresh()->image_is_custom);
        $this->actingAs($managed->user)->putJson($this->link($managed).'/settings/docker-image', ['docker_image' => 'example:next'])
            ->assertNoContent();
        $this->actingAs($custom->user)->putJson($this->link($custom).'/settings/docker-image', ['docker_image' => 'example:next'])
            ->assertBadRequest();
    }
}
