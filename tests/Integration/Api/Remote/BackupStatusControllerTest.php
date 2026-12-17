<?php

namespace Tests\Integration\Api\Remote;

use App\Events\ActivityLogged;
use App\Events\Server\Updated as ServerUpdated;
use App\Extensions\Backups\BackupManager;
use App\Jobs\Backups\RotateBackupsJob;
use App\Models\Backup;
use App\Models\Server;
use App\Repositories\Agent\DaemonServerRepository;
use App\Services\Servers\SuspensionService;
use Aws\Result;
use Carbon\CarbonImmutable;
use GuzzleHttp\Promise\Create;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Integration\IntegrationTestCase;
use Tests\Traits\Integration\UsesCommittedDatabase;

class BackupStatusControllerTest extends IntegrationTestCase
{
    use UsesCommittedDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_failed_replacement_preserves_existing_backup(): void
    {
        $server = $this->createServerModel(['backup_limit' => 1]);
        $existing = Backup::factory()->for($server)->create(['created_at' => CarbonImmutable::now()->subHour()]);
        $replacement = Backup::factory()->for($server)->create([
            'is_successful' => false,
            'completed_at' => null,
        ]);

        $this->sendBackupStatus($server, $replacement, false)->assertNoContent();

        $this->assertNotSoftDeleted($existing);
        $this->assertFalse($replacement->refresh()->is_successful);
        $this->assertNotNull($replacement->completed_at);
        Queue::assertNotPushed(RotateBackupsJob::class);
    }

    public function test_successful_replacement_queues_backup_rotation(): void
    {
        $server = $this->createServerModel(['backup_limit' => 1]);
        $existing = Backup::factory()->for($server)->create(['created_at' => CarbonImmutable::now()->subHour()]);
        $replacement = Backup::factory()->for($server)->create([
            'is_successful' => false,
            'completed_at' => null,
        ]);

        $this->sendBackupStatus($server, $replacement, true)->assertNoContent();

        $this->assertNotSoftDeleted($existing);
        $this->assertTrue($replacement->refresh()->is_successful);
        Queue::assertPushed(RotateBackupsJob::class, function (RotateBackupsJob $job) use ($server, $replacement) {
            return $job->serverId === $server->id
                && $job->backupId === $replacement->id
                && $job->tries === 3;
        });
    }

    public function test_successful_status_retry_queues_rotation_again(): void
    {
        $server = $this->createServerModel(['backup_limit' => 1]);
        $replacement = Backup::factory()->for($server)->create();

        $this->sendBackupStatus($server, $replacement, true)->assertNoContent();

        Queue::assertPushed(RotateBackupsJob::class, function (RotateBackupsJob $job) use ($replacement) {
            return $job->backupId === $replacement->id;
        });
    }

    public static function diskSwitchOutcomes(): array
    {
        return [
            'S3 success with listed parts' => [Backup::ADAPTER_AWS_S3, true, null],
            'S3 success with reported parts' => [Backup::ADAPTER_AWS_S3, true, [['etag' => 'part-etag', 'part_number' => 1]]],
            'S3 failure' => [Backup::ADAPTER_AWS_S3, false, null],
            'local success' => [Backup::ADAPTER_WINGS, true, null],
            'local failure' => [Backup::ADAPTER_WINGS, false, null],
        ];
    }

    #[DataProvider('diskSwitchOutcomes')]
    public function test_completion_uses_recorded_disk_after_default_changes(string $disk, bool $successful, ?array $parts): void
    {
        $commands = [];
        $uploadedParts = [['ETag' => 'part-etag', 'PartNumber' => 1]];
        config()->set('backups.disks.s3', [
            'adapter' => 's3',
            'region' => 'us-east-1',
            'bucket' => 'test-bucket',
            'credentials' => ['key' => 'test', 'secret' => 'test'],
            'handler' => function ($command) use (&$commands, $uploadedParts) {
                $commands[$command->getName()] = $command->toArray();

                return Create::promiseFor(new Result(['Parts' => $uploadedParts]));
            },
        ]);
        $manager = $this->app->make(BackupManager::class);
        $manager->setDefaultAdapter($disk);
        $server = $this->createServerModel();
        $backup = Backup::factory()->for($server)->create([
            'disk' => $manager->getDefaultAdapter(),
            'is_successful' => false,
            'completed_at' => null,
            'upload_id' => $disk === Backup::ADAPTER_AWS_S3 ? 'upload-id' : null,
        ]);
        $manager->setDefaultAdapter($disk === Backup::ADAPTER_AWS_S3 ? Backup::ADAPTER_WINGS : Backup::ADAPTER_AWS_S3);

        $this->sendBackupStatus($server, $backup, $successful, $parts)->assertNoContent();

        $this->assertSame($successful, $backup->refresh()->is_successful);
        $this->assertNotNull($backup->completed_at);
        $this->assertSame($successful ? 'sha256:test' : null, $backup->checksum);
        $this->assertSame($successful ? 123 : 0, $backup->bytes);
        if ($disk === Backup::ADAPTER_AWS_S3) {
            $operation = $successful ? 'CompleteMultipartUpload' : 'AbortMultipartUpload';
            $this->assertSame($successful && $parts === null ? ['ListParts', $operation] : [$operation], array_keys($commands));
            $this->assertSame('test-bucket', $commands[$operation]['Bucket']);
            $this->assertSame($backup->storageKey(), $commands[$operation]['Key']);
            $this->assertSame('upload-id', $commands[$operation]['UploadId']);
            if ($successful) {
                $this->assertSame($uploadedParts, $commands[$operation]['MultipartUpload']['Parts']);
            }
        } else {
            $this->assertSame([], $commands);
        }
    }

    public static function restorationOutcomes(): array
    {
        return [
            'successful' => [true],
            'failed' => [false],
        ];
    }

    #[DataProvider('restorationOutcomes')]
    public function test_restore_completion_preserves_intervening_suspension(bool $successful): void
    {
        $server = $this->createServerModel(['status' => Server::STATUS_RESTORING_BACKUP]);
        $backup = Backup::factory()->for($server)->create();
        $repository = \Mockery::mock(DaemonServerRepository::class);
        $repository->expects('setServer')->with($server)->andReturnSelf();
        $repository->expects('sync')->andReturnSelf();
        $this->app->instance(DaemonServerRepository::class, $repository);

        $this->app->make(SuspensionService::class)->toggle($server);
        $this->assertTrue($server->refresh()->isSuspended());
        Event::fake([ActivityLogged::class, ServerUpdated::class]);

        $this->sendRestoreStatus($server, $backup, $successful)->assertNoContent();

        $this->assertTrue($server->refresh()->isSuspended());
        $this->assertActivityLogged($successful ? 'server:backup.restore-complete' : 'server:backup.restore-failed');
        Event::assertNotDispatched(ServerUpdated::class);
    }

    #[DataProvider('restorationOutcomes')]
    public function test_restore_completion_preserves_suspension_after_server_is_loaded(bool $successful): void
    {
        $server = $this->createServerModel(['status' => Server::STATUS_RESTORING_BACKUP]);
        $backup = Backup::factory()->for($server)->create();
        $suspended = false;
        Event::listen('eloquent.retrieved: '.Server::class, function (Server $loaded) use ($server, &$suspended) {
            if (! $suspended && $loaded->is($server)) {
                $suspended = true;
                $server->update(['status' => Server::STATUS_SUSPENDED]);
            }
        });

        $this->sendRestoreStatus($server, $backup, $successful)->assertNoContent();

        $this->assertTrue($suspended);
        $this->assertTrue($server->refresh()->isSuspended());
    }

    #[DataProvider('restorationOutcomes')]
    public function test_restore_completion_retries_after_concurrent_sqlite_suspension(bool $successful): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('SQLite snapshot conflict regression.');
        }

        $server = $this->createServerModel(['status' => Server::STATUS_RESTORING_BACKUP]);
        $backup = Backup::factory()->for($server)->create();
        DB::statement('PRAGMA journal_mode=WAL');
        $writer = new \PDO('sqlite:'.DB::connection()->getDatabaseName());
        $suspended = false;
        Event::listen('eloquent.retrieved: '.Server::class, function (Server $loaded) use ($server, $writer, &$suspended) {
            if (! $suspended && $loaded->is($server) && DB::transactionLevel() > 0) {
                $suspended = true;
                $statement = $writer->prepare('UPDATE servers SET status = ? WHERE id = ?');
                $statement->execute([Server::STATUS_SUSPENDED, $server->id]);
            }
        });

        $this->sendRestoreStatus($server, $backup, $successful)->assertNoContent();

        $this->assertTrue($suspended);
        $this->assertTrue($server->refresh()->isSuspended());
        $this->assertActivityLogged($successful ? 'server:backup.restore-complete' : 'server:backup.restore-failed');
    }

    #[DataProvider('restorationOutcomes')]
    public function test_restore_completion_clears_restoring_status(bool $successful): void
    {
        $server = $this->createServerModel(['status' => Server::STATUS_RESTORING_BACKUP]);
        $backup = Backup::factory()->for($server)->create();
        Event::fake([ActivityLogged::class, ServerUpdated::class]);

        $this->sendRestoreStatus($server, $backup, $successful)->assertNoContent();

        $this->assertNull($server->refresh()->status);
        $this->assertActivityLogged($successful ? 'server:backup.restore-complete' : 'server:backup.restore-failed');
        Event::assertDispatched(ServerUpdated::class, function (ServerUpdated $event) use ($server) {
            return $event->server->is($server) && $event->server->status === null;
        });
    }

    private function sendRestoreStatus(Server $server, Backup $backup, bool $successful)
    {
        return $this
            ->withHeader('Authorization', "Bearer {$server->node->daemon_token_id}.{$server->node->getDecryptedKey()}")
            ->postJson("/api/remote/backups/{$backup->uuid}/restore", ['successful' => $successful]);
    }

    private function sendBackupStatus(Server $server, Backup $backup, bool $successful, ?array $parts = null)
    {
        $data = ['successful' => $successful];
        if ($parts !== null) {
            $data['parts'] = $parts;
        }
        if ($successful) {
            $data += [
                'checksum' => 'test',
                'checksum_type' => 'sha256',
                'size' => 123,
            ];
        }

        return $this
            ->withHeader('Authorization', "Bearer {$server->node->daemon_token_id}.{$server->node->getDecryptedKey()}")
            ->postJson("/api/remote/backups/{$backup->uuid}", $data);
    }
}
