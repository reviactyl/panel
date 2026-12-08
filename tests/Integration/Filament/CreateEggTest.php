<?php

namespace Tests\Integration\Filament;

use App\Filament\Resources\Nests\Eggs\Pages\CreateEgg;
use App\Filament\Resources\Nests\Eggs\Pages\EditEgg;
use App\Filament\Resources\Nests\Pages\EditNest;
use App\Filament\Resources\Nests\RelationManagers\EggsRelationManager;
use App\Models\Egg;
use App\Models\Nest;
use App\Models\User;
use App\Services\Eggs\EggConfigurationService;
use App\Services\Eggs\EggCreationService;
use App\Services\Eggs\EggImageService;
use App\Services\Eggs\Sharing\EggExporterService;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Integration\IntegrationTestCase;

class CreateEggTest extends IntegrationTestCase
{
    #[DataProvider('jsonUpdateImages')]
    public function test_admin_can_update_an_existing_egg_from_json(string $kind): void
    {
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $egg = $this->createServerModel()->egg;
        $contents = file_get_contents(public_path('reviactyl/icon.png'));
        app(EggImageService::class)->store($egg, UploadedFile::fake()->createWithContent('original.png', $contents));
        $original = $egg->image;
        $parsed = json_decode(app(EggExporterService::class)->handle($egg->id), true, flags: JSON_THROW_ON_ERROR);
        $parsed['name'] = 'Updated from JSON';
        $parsed['image'] = match ($kind) {
            'url' => 'https://example.com/replacement.png',
            'embedded' => 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7',
            default => null,
        };
        if ($kind === 'missing') {
            unset($parsed['image']);
        } elseif ($kind === 'legacy') {
            $parsed['meta']['version'] = 'PTDL_v1';
            $parsed['image'] = 'quay.io/pterodactyl/core:python';
        }

        Livewire::test(EditEgg::class, ['record' => $egg->id])
            ->callAction('import', data: ['file' => UploadedFile::fake()->createWithContent('egg.json', json_encode($parsed, JSON_THROW_ON_ERROR))])
            ->assertHasNoActionErrors()
            ->assertFormSet(['name' => 'Updated from JSON'])
            ->assertNotified();

        $egg->refresh();
        $this->assertSame('Updated from JSON', $egg->name);
        if ($kind === 'url') {
            $this->assertSame($parsed['image'], $egg->image);
            $this->assertDatabaseMissing('egg_images', ['egg_id' => $egg->id]);
        } elseif ($kind === 'embedded') {
            $this->assertSame(base64_decode(explode(',', $parsed['image'], 2)[1]), $this->get($egg->image_url)->assertOk()->getContent());
        } else {
            $this->assertSame($original, $egg->image);
            $this->assertSame($contents, $this->get($egg->image_url)->assertOk()->getContent());
        }
        if ($kind === 'legacy') {
            $this->assertSame(['quay.io/pterodactyl/core:python' => 'quay.io/pterodactyl/core:python'], $egg->docker_images);
        }
    }

    public static function jsonUpdateImages(): array
    {
        return [['url'], ['embedded'], ['missing'], ['null'], ['legacy']];
    }

    public function test_admin_json_update_rejects_invalid_json_without_changing_the_egg(): void
    {
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $egg = $this->createServerModel()->egg;
        $original = $egg->getAttributes();

        Livewire::test(EditEgg::class, ['record' => $egg->id])
            ->callAction('import', data: ['file' => UploadedFile::fake()->createWithContent('egg.json', '{invalid json')])
            ->assertHasActionErrors(['file']);

        $this->assertSame($original, $egg->fresh()->getAttributes());
    }

    public function test_non_admin_cannot_open_the_egg_json_update_page(): void
    {
        $this->actingAs(User::factory()->create(['root_admin' => false]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $egg = $this->createServerModel()->egg;

        Livewire::test(EditEgg::class, ['record' => $egg->id])->assertForbidden();
    }

    public function test_uploaded_image_is_stored_as_base64_and_editor_state_stays_small(): void
    {
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $egg = $this->createServerModel()->egg;
        $contents = str_pad(file_get_contents(public_path('reviactyl/icon.png')), 10 * 1024 * 1024, "\0");
        $file = UploadedFile::fake()->createWithContent('custom.png', $contents);

        $page = Livewire::test(EditEgg::class, ['record' => $egg->id])
            ->set('eggImageUpload', $file)
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame('data:image/png;base64,'.base64_encode($contents), DB::table('egg_images')->where('egg_id', $egg->id)->value('data'));
        $page = Livewire::test(EditEgg::class, ['record' => $egg->id]);
        $this->assertStringNotContainsString('data:image/png;base64,', json_encode($page->get('data')));
        $page->call('save')->assertHasNoFormErrors();
        $this->assertSame('data:image/png;base64,'.base64_encode($contents), DB::table('egg_images')->where('egg_id', $egg->id)->value('data'));

        $url = $egg->fresh()->image_url;
        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame($contents, $response->getContent());
        $this->get($url, ['If-None-Match' => $response->headers->get('ETag')])->assertStatus(304);
        $this->get(preg_replace('/[a-f0-9]{32}\/image$/', str_repeat('0', 32).'/image', $url))->assertNotFound();

        $replacement = file_get_contents(public_path('reviactyl/icon.png'));
        $page->set('eggImageUpload', UploadedFile::fake()->createWithContent('replacement.png', $replacement))
            ->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseCount('egg_images', 1);
        $this->get($url)->assertNotFound();
        $url = $egg->fresh()->image_url;
        $this->assertSame($replacement, $this->get($url)->assertOk()->getContent());

        $page->fillForm(['image' => null])->call('save')->assertHasNoFormErrors();
        $this->assertNull($egg->fresh()->image);
        $this->assertDatabaseMissing('egg_images', ['egg_id' => $egg->id]);
        $this->get($url)->assertNotFound();
    }

    public function test_existing_image_urls_can_be_kept_or_replaced(): void
    {
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $egg = $this->createServerModel()->egg;
        $egg->update(['image' => 'https://example.com/old.png']);
        Livewire::test(EditEgg::class, ['record' => $egg->id])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('https://example.com/old.png', $egg->fresh()->image);
        Livewire::test(EditEgg::class, ['record' => $egg->id])
            ->set('data.image', 'https://example.com/new.png')
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('https://example.com/new.png', $egg->fresh()->image);
        $this->assertDatabaseMissing('egg_images', ['egg_id' => $egg->id]);
    }

    public function test_invalid_upload_keeps_the_previous_choice_and_a_url_can_replace_an_upload(): void
    {
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $egg = $this->createServerModel()->egg;
        $egg->update(['image' => 'https://example.com/old.png']);
        $contents = file_get_contents(public_path('reviactyl/icon.png'));
        $page = Livewire::test(EditEgg::class, ['record' => $egg->id])
            ->set('eggImageUpload', UploadedFile::fake()->createWithContent('custom.png', $contents));
        $preview = $page->get('data')['image'];
        $this->assertStringContainsString('preview-file', $preview);
        $this->assertSame('https://example.com/old.png', $egg->fresh()->image);

        $page->set('eggImageUpload', UploadedFile::fake()->createWithContent('invalid.txt', 'not an image'))
            ->assertHasErrors('eggImageUpload')
            ->assertSet('data.image', $preview);
        $page->call('save')->assertHasNoFormErrors();
        $this->assertSame('data:image/png;base64,'.base64_encode($contents), DB::table('egg_images')->where('egg_id', $egg->id)->value('data'));

        $page->set('eggImageUpload', UploadedFile::fake()->createWithContent('another.png', $contents))
            ->set('data.image', 'https://example.com/new.png')
            ->assertSet('eggImageFile', null)
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('https://example.com/new.png', $egg->fresh()->image);
        $this->assertDatabaseMissing('egg_images', ['egg_id' => $egg->id]);
    }

    public function test_an_image_can_be_uploaded_when_creating_an_egg(): void
    {
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $contents = '<svg xmlns="http://www.w3.org/2000/svg"><path d="M0 0h10v10H0z"/></svg>';
        Livewire::test(CreateEgg::class)
            ->fillForm([
                'nest_id' => Nest::factory()->create()->id,
                'name' => 'Uploaded image',
                'docker_images' => ['Demo' => 'alpine:3.20'],
                'startup' => 'echo demo',
                'config_stop' => 'stop',
                'config_startup' => '{"done":"ready"}',
                'config_logs' => '{}',
                'config_files' => '{}',
                'script_container' => 'alpine:3.20',
                'script_entry' => 'sh',
                'script_install' => '#!/bin/sh',
            ])
            ->set('eggImageUpload', UploadedFile::fake()->createWithContent('image.svg', $contents))
            ->call('create')->assertHasNoFormErrors()->assertRedirect();
        $egg = Egg::query()->where('name', 'Uploaded image')->sole();
        $this->assertSame('data:image/svg+xml;base64,'.base64_encode($contents), DB::table('egg_images')->where('egg_id', $egg->id)->value('data'));
        $this->assertSame($contents, $this->get($egg->image_url)->assertOk()->getContent());
        $egg->delete();
        $this->assertDatabaseMissing('egg_images', ['egg_id' => $egg->id]);
    }

    public function test_nest_from_create_link_is_preselected_and_can_be_changed(): void
    {
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $originalNest = Nest::factory()->create();
        $selectedNest = Nest::factory()->create();

        foreach ([$originalNest, $selectedNest] as $nest) {
            $name = 'Egg for nest '.$nest->id;

            Livewire::withQueryParams(['nest_id' => $originalNest->id])
                ->test(CreateEgg::class)
                ->assertFormSet(['nest_id' => $originalNest->id])
                ->fillForm([
                    'nest_id' => $nest->id,
                    'name' => $name,
                    'docker_images' => ['Demo' => 'alpine:3.20'],
                    'startup' => 'echo demo',
                    'config_stop' => 'stop',
                    'config_startup' => '{"done":"ready"}',
                    'config_logs' => '{}',
                    'config_files' => '{}',
                    'script_container' => 'alpine:3.20',
                    'script_entry' => 'sh',
                    'script_install' => '#!/bin/sh',
                ])
                ->call('create')
                ->assertHasNoFormErrors()
                ->assertRedirect();

            $egg = Egg::query()->where('name', $name)->sole();
            $this->assertSame($nest->id, $egg->nest_id);
            $this->assertSame('Created', $egg->creation_source_label);
        }
    }

    public function test_secret_variable_can_be_configured_in_the_editor(): void
    {
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $server = $this->createServerModel();
        Livewire::test(EditEgg::class, ['record' => $server->egg_id])
            ->fillForm(['variables' => ['secret' => [
                'name' => 'Git Access Token', 'env_variable' => 'GIT_TOKEN',
                'default_value' => '', 'rules' => ['nullable', 'string', 'max:100'],
                'user_viewable' => true, 'user_editable' => true, 'is_secret' => true,
            ]]])
            ->call('save')->assertHasNoFormErrors();
        $variable = $server->egg->variables()->where('env_variable', 'GIT_TOKEN')->sole();
        $this->assertTrue($variable->is_secret);
        $this->assertSame('nullable|string|max:100', $variable->rules);
    }

    public function test_editor_rejects_duplicate_environment_names(): void
    {
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $server = $this->createServerModel();
        $variable = [
            'name' => 'Test option', 'env_variable' => 'TEST_OPTION',
            'default_value' => 'value', 'rules' => ['required', 'string'],
            'user_viewable' => true, 'user_editable' => true,
        ];

        Livewire::test(EditEgg::class, ['record' => $server->egg_id])
            ->fillForm(['variables' => ['first' => $variable, 'second' => $variable]])
            ->call('save')
            ->assertHasFormErrors(['variables.first.env_variable', 'variables.second.env_variable']);

        $this->assertDatabaseMissing('egg_variables', ['egg_id' => $server->egg_id, 'env_variable' => 'TEST_OPTION']);
    }

    #[DataProvider('deletionActions')]
    public function test_deletion_preserves_parent_eggs_and_dependent_server_configuration(string $action): void
    {
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $server = $this->createServerModel();
        $parent = $server->egg;
        $parent->forceFill(['config_files' => '{}'])->save();
        $child = app(EggCreationService::class)->handle([
            'nest_id' => $parent->nest_id,
            'name' => 'Dependent egg',
            'docker_images' => $parent->docker_images,
            'startup' => $parent->startup,
            'config_from' => $parent->id,
        ]);
        $server->forceFill(['egg_id' => $child->id])->save();
        $configuration = app(EggConfigurationService::class)->handle($server->fresh());
        $this->assertSame(0, $parent->servers()->count());
        $this->assertNull($child->config_files);

        if ($action === 'edit') {
            $page = Livewire::test(EditEgg::class, ['record' => $parent->id])->callAction('delete');
        } else {
            $page = Livewire::test(EggsRelationManager::class, [
                'ownerRecord' => $parent->nest,
                'pageClass' => EditNest::class,
            ]);
            if ($action === 'row') {
                $page->callTableAction('delete', $parent);
            } else {
                $unused = $this->cloneEggAndVariables($parent);
                $unused->name = 'Unused egg';
                $unused->save();
                $page->callTableBulkAction('delete', [$parent, $child, $unused]);
                $this->assertModelMissing($unused);
            }
        }

        $page->assertNotified(Notification::make()
            ->title(trans('admin/eggs.notices.cannot_delete'))
            ->body(trans('exceptions.nest.egg.has_children'))
            ->status($action === 'bulk' ? 'warning' : 'danger'));
        $this->assertModelExists($parent);
        $this->assertModelExists($child);
        $this->assertSame($parent->id, $child->fresh()->config_from);
        $this->assertSame($configuration, app(EggConfigurationService::class)->handle($server->fresh()));
    }

    #[DataProvider('deletionActions')]
    public function test_deletion_allows_eggs_without_servers_or_dependents(string $action): void
    {
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $egg = $this->cloneEggAndVariables($this->createServerModel()->egg);

        if ($action === 'edit') {
            Livewire::test(EditEgg::class, ['record' => $egg->id])->callAction('delete');
        } else {
            $page = Livewire::test(EggsRelationManager::class, [
                'ownerRecord' => $egg->nest,
                'pageClass' => EditNest::class,
            ]);
            if ($action === 'row') {
                $page->callTableAction('delete', $egg);
            } else {
                $page->callTableBulkAction('delete', [$egg]);
            }
        }

        $this->assertModelMissing($egg);
    }

    public static function deletionActions(): array
    {
        return [['edit'], ['row'], ['bulk']];
    }

    public function test_nest_is_required_without_a_create_link_default(): void
    {
        $this->actingAs(User::factory()->create(['root_admin' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(CreateEgg::class)
            ->assertFormSet(['nest_id' => null])
            ->call('create')
            ->assertHasFormErrors(['nest_id' => 'required']);

        $this->assertDatabaseCount('eggs', 0);
    }
}
