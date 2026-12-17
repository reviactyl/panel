<?php

namespace Tests\Integration\Api\Client\Server\Database;

use App\Contracts\Extensions\HashidsInterface;
use App\Exceptions\Service\Database\DatabaseImportException;
use App\Jobs\Databases\ImportDatabaseJob;
use App\Models\Database;
use App\Models\DatabaseHost;
use App\Models\Permission;
use App\Models\Server;
use App\Services\Databases\DatabaseExportService;
use App\Services\Databases\DatabaseImportService;
use App\Services\Databases\DatabaseImportStatusService;
use App\Services\Databases\Transfer\DatabaseConnectionFactory;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Integration\Api\Client\ClientApiIntegrationTestCase;
use Tests\Traits\Integration\UsesCommittedDatabase;

class DatabaseTransferTest extends ClientApiIntegrationTestCase
{
    use UsesCommittedDatabase;

    public function test_uploaded_file_is_queued_for_import()
    {
        Queue::fake();
        Storage::fake('local');

        [$user, $server] = $this->generateTestAccount();
        $database = $this->createDatabase($server);

        $this->actingAs($user)
            ->post($this->databaseLink($server, $database, '/import'), [
                'wipe' => '1',
                'file' => UploadedFile::fake()->createWithContent('dump.sql', 'SELECT 1;'),
            ], ['Accept' => 'application/json'])
            ->assertStatus(202)
            ->assertJsonPath('object', 'database_import')
            ->assertJsonPath('attributes.state', DatabaseImportStatusService::STATE_RUNNING);

        Queue::assertPushed(ImportDatabaseJob::class, function (ImportDatabaseJob $job) use ($database) {
            return $job->database === $database->id
                && $job->wipe
                && is_null($job->remote)
                && Storage::disk('local')->get($job->file) === 'SELECT 1;';
        });

        $this->assertActivityLogged('server:database.import');
    }

    #[DataProvider('fileNameDataProvider')]
    public function test_sql_files_can_be_uploaded_compressed(string $name)
    {
        Queue::fake();
        Storage::fake('local');

        [$user, $server] = $this->generateTestAccount();
        $database = $this->createDatabase($server);

        $this->actingAs($user)
            ->post($this->databaseLink($server, $database, '/import'), [
                'file' => UploadedFile::fake()->createWithContent($name, 'SELECT 1;'),
            ], ['Accept' => 'application/json'])
            ->assertStatus(202);

        Queue::assertPushed(ImportDatabaseJob::class);
    }

    public static function fileNameDataProvider(): array
    {
        return [['dump.sql'], ['dump.sql.gz'], ['dump.SQL.ZIP']];
    }

    public function test_remote_database_is_queued_for_import()
    {
        Queue::fake();

        [$user, $server] = $this->generateTestAccount();
        $database = $this->createDatabase($server);

        $this->actingAs($user)
            ->postJson($this->databaseLink($server, $database, '/import'), [
                'remote_host' => 'db.example.com',
                'remote_port' => 3307,
                'remote_database' => 'source',
                'remote_username' => 'user',
                'remote_password' => 'secret',
            ])
            ->assertStatus(202);

        Queue::assertPushed(ImportDatabaseJob::class, function (ImportDatabaseJob $job) {
            return ! $job->wipe && is_null($job->file) && $job->remote === [
                'host' => 'db.example.com',
                'port' => 3307,
                'database' => 'source',
                'username' => 'user',
                'password' => 'secret',
            ];
        });
    }

    public function test_database_cannot_be_changed_while_an_import_is_running()
    {
        Queue::fake();
        Storage::fake('local');

        [$user, $server] = $this->generateTestAccount();
        $database = $this->createDatabase($server);

        $this->app->make(DatabaseImportStatusService::class)->start($database);

        $this->actingAs($user)
            ->post($this->databaseLink($server, $database, '/import'), [
                'file' => UploadedFile::fake()->createWithContent('dump.sql', 'SELECT 1;'),
            ], ['Accept' => 'application/json'])
            ->assertStatus(409);

        $this->actingAs($user)
            ->getJson($this->databaseLink($server, $database, '/export'))
            ->assertStatus(409);

        $this->actingAs($user)
            ->deleteJson($this->databaseLink($server, $database, ''))
            ->assertStatus(409);

        $this->actingAs($user)
            ->postJson($this->databaseLink($server, $database, '/rotate-password'))
            ->assertStatus(409);

        Queue::assertNotPushed(ImportDatabaseJob::class);
    }

    public function test_import_source_is_validated()
    {
        Queue::fake();
        Storage::fake('local');

        [$user, $server] = $this->generateTestAccount();
        $database = $this->createDatabase($server);
        $link = $this->databaseLink($server, $database, '/import');

        $this->actingAs($user)->postJson($link, ['wipe' => true])->assertUnprocessable();

        foreach (['dump.txt', 'backup.gz', 'backup.tar.gz', 'archive.zip'] as $name) {
            $this->actingAs($user)
                ->post($link, ['file' => UploadedFile::fake()->createWithContent($name, 'SELECT 1;')], ['Accept' => 'application/json'])
                ->assertUnprocessable();
        }

        $this->actingAs($user)
            ->post($link, [
                'file' => UploadedFile::fake()->createWithContent('dump.sql', 'SELECT 1;'),
                'remote_host' => 'db.example.com',
                'remote_port' => 3306,
                'remote_database' => 'source',
                'remote_username' => 'user',
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable();

        $this->actingAs($user)
            ->postJson($link, ['remote_host' => 'db.example.com', 'remote_port' => 70000, 'remote_database' => 'a;host=b', 'remote_username' => 'user'])
            ->assertUnprocessable();

        Queue::assertNotPushed(ImportDatabaseJob::class);

        $this->assertNull($this->app->make(DatabaseImportStatusService::class)->get($database));
    }

    public function test_import_status_and_database_list_report_the_last_import()
    {
        [$user, $server] = $this->generateTestAccount();
        $database = $this->createDatabase($server);

        $this->actingAs($user)
            ->getJson($this->databaseLink($server, $database, '/import'))
            ->assertOk()
            ->assertJsonPath('attributes', null);

        $status = $this->app->make(DatabaseImportStatusService::class);
        $status->start($database);
        $status->fail($database, DatabaseImportException::STATEMENT_FAILED, '#2: Table does not exist');

        $this->actingAs($user)
            ->getJson($this->databaseLink($server, $database, '/import'))
            ->assertOk()
            ->assertJsonPath('attributes.state', DatabaseImportStatusService::STATE_FAILED)
            ->assertJsonPath('attributes.error', DatabaseImportException::STATEMENT_FAILED)
            ->assertJsonPath('attributes.detail', '#2: Table does not exist');

        $this->actingAs($user)
            ->getJson($this->link($server, '/databases'))
            ->assertOk()
            ->assertJsonPath('data.0.attributes.import.state', DatabaseImportStatusService::STATE_FAILED);

        $this->assertNotNull($status->start($database));
    }

    public function test_database_is_exported_as_a_download()
    {
        [$user, $server] = $this->generateTestAccount();
        $database = $this->createDatabase($server);

        $this->mock(DatabaseExportService::class)
            ->expects('handle')
            ->withArgs(fn (Database $model, ?string $compress) => $model->is($database) && $compress === 'zip')
            ->andReturn(function () {
                echo 'dump';
            });

        $response = $this->actingAs($user)->get($this->databaseLink($server, $database, '/export?compress=zip'));

        $response->assertOk()->assertHeader('Content-Type', 'application/zip');
        $this->assertMatchesRegularExpression(
            '/^attachment; filename='.preg_quote($database->database, '/').'_[\d\-_]+\.sql\.zip$/',
            $response->headers->get('Content-Disposition')
        );
        $this->assertSame('dump', $response->streamedContent());

        $this->assertActivityLogged('server:database.export');

        $this->actingAs($user)->getJson($this->databaseLink($server, $database, '/export?compress=rar'))->assertUnprocessable();
    }

    #[DataProvider('sequenceCacheDataProvider')]
    public function test_mariadb_sequences_round_trip_with_tables_and_views(string $cacheClause, int $nextId): void
    {
        $connection = $this->app->make('db')->connection();
        if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'])) {
            $this->markTestSkipped('Requires MariaDB sequences.');
        }
        $admin = $connection->getPdo();
        if (! str_contains($admin->getAttribute(\PDO::ATTR_SERVER_VERSION), 'MariaDB')) {
            $this->markTestSkipped('Requires MariaDB sequences.');
        }

        $encrypter = $this->app->make(Encrypter::class);
        $host = new DatabaseHost([
            'host' => $connection->getConfig('host'),
            'port' => $connection->getConfig('port'),
            'username' => $connection->getConfig('username'),
            'password' => $encrypter->encrypt($connection->getConfig('password') ?? ''),
        ]);
        $suffix = bin2hex(random_bytes(8));
        $database = new Database(['database' => 'sequences_'.$suffix, 'username' => 'seq_'.$suffix]);
        $database->setRelation('host', $host);
        $factory = $this->app->make(DatabaseConnectionFactory::class);
        $path = tempnam(sys_get_temp_dir(), 'sequence-dump-');

        try {
            $admin->exec('CREATE DATABASE `'.$database->database.'`');
            $source = $factory->forHost($host, $database->database);
            $source->exec('CREATE SEQUENCE standalone_seq START WITH 41 INCREMENT BY 3 '.$cacheClause);
            $source->exec('CREATE TABLE items (id INT DEFAULT (NEXT VALUE FOR standalone_seq) PRIMARY KEY, value INT)');
            $source->exec('INSERT INTO items (value) VALUES (7), (8), (9)');
            $source->exec('CREATE VIEW item_view AS SELECT id, value FROM items');

            ob_start();
            try {
                ($this->app->make(DatabaseExportService::class)->handle($database))();
                $sql = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            $this->assertStringContainsString('CREATE SEQUENCE `standalone_seq`', $sql);
            $this->assertStringNotContainsString('INSERT INTO `standalone_seq`', $sql);
            file_put_contents($path, $sql);
            $source = null;
            $admin->exec('DROP DATABASE `'.$database->database.'`');
            $admin->exec('CREATE DATABASE `'.$database->database.'`');

            $this->app->make(DatabaseImportService::class)->fromFile($database, $path);
            $restored = $factory->forHost($host, $database->database);
            $this->assertSame('SEQUENCE', $restored->query("SHOW FULL TABLES LIKE 'standalone_seq'")->fetch()[1]);
            $rows = $restored->query('SELECT id, value FROM item_view ORDER BY id')->fetchAll(\PDO::FETCH_NUM);
            $this->assertSame([[41, 7], [44, 8], [47, 9]], array_map(fn (array $row) => array_map('intval', $row), $rows));
            $restored->exec('INSERT INTO items (value) VALUES (10)');
            $this->assertSame($nextId, (int) $restored->query('SELECT id FROM items WHERE value = 10')->fetchColumn());
        } finally {
            $admin->exec('DROP DATABASE IF EXISTS `'.$database->database.'`');
            $factory->deleteImportUser($database);
            unlink($path);
        }
    }

    public static function sequenceCacheDataProvider(): array
    {
        return [
            'uncached sequence' => ['NOCACHE', 50],
            'partially consumed cache' => ['CACHE 10', 71],
        ];
    }

    public function test_import_and_export_require_their_own_permissions()
    {
        Queue::fake();

        [$user, $server] = $this->generateTestAccount([Permission::ACTION_DATABASE_READ, Permission::ACTION_DATABASE_UPDATE]);
        $database = $this->createDatabase($server);

        $this->actingAs($user)->getJson($this->databaseLink($server, $database, '/import'))->assertOk();
        $this->actingAs($user)->getJson($this->databaseLink($server, $database, '/export'))->assertForbidden();
        $this->actingAs($user)
            ->postJson($this->databaseLink($server, $database, '/import'), ['remote_host' => 'db.example.com'])
            ->assertForbidden();

        Queue::assertNotPushed(ImportDatabaseJob::class);
    }

    public function test_job_imports_the_file_and_records_the_result()
    {
        Storage::fake('local');
        Storage::disk('local')->put('database-imports/dump.sql', 'SELECT 1;');

        [, $server] = $this->generateTestAccount();
        $database = $this->createDatabase($server);

        $status = $this->app->make(DatabaseImportStatusService::class);
        $token = $status->start($database);

        $this->mock(DatabaseImportService::class)
            ->expects('fromFile')
            ->withArgs(fn (Database $model, string $path, bool $wipe) => $model->is($database) && $wipe && str_ends_with($path, 'database-imports/dump.sql'))
            ->andReturn(12);

        $this->app->call([new ImportDatabaseJob($database->id, 'database-imports/dump.sql', null, $token, true), 'handle']);

        $this->assertSame(DatabaseImportStatusService::STATE_COMPLETED, $status->get($database)['state']);
        $this->assertSame(12, $status->get($database)['statements']);
        $this->assertFalse($status->isRunning($database));
        Storage::disk('local')->assertMissing('database-imports/dump.sql');
    }

    public function test_job_does_not_run_while_another_import_holds_the_database()
    {
        Storage::fake('local');
        Storage::disk('local')->put('database-imports/dump.sql', 'SELECT 1;');

        [, $server] = $this->generateTestAccount();
        $database = $this->createDatabase($server);

        $status = $this->app->make(DatabaseImportStatusService::class);
        $token = $status->start($database);

        $lock = Cache::lock('database:import:'.$database->id.':job', 60);
        $this->assertTrue($lock->get());

        $this->mock(DatabaseImportService::class)->shouldNotReceive('fromFile');

        $this->app->call([new ImportDatabaseJob($database->id, 'database-imports/dump.sql', null, $token, true), 'handle']);

        $this->assertSame(DatabaseImportStatusService::STATE_FAILED, $status->get($database)['state']);
        Storage::disk('local')->assertMissing('database-imports/dump.sql');

        $lock->release();
    }

    public function test_duplicate_job_leaves_the_running_import_alone()
    {
        Storage::fake('local');
        Storage::disk('local')->put('database-imports/dump.sql', 'SELECT 1;');

        [, $server] = $this->generateTestAccount();
        $database = $this->createDatabase($server);

        $status = $this->app->make(DatabaseImportStatusService::class);
        $token = $status->start($database);

        $lock = Cache::lock('database:import:'.$database->id.':job', 60, $token);
        $this->assertTrue($lock->get());

        $this->mock(DatabaseImportService::class)->shouldNotReceive('fromFile');

        $this->app->call([new ImportDatabaseJob($database->id, 'database-imports/dump.sql', null, $token, true), 'handle']);

        $this->assertTrue($status->isRunning($database));
        $this->assertTrue($status->owns($database, $token));
        Storage::disk('local')->assertExists('database-imports/dump.sql');

        $lock->release();
    }

    public function test_job_does_not_run_after_its_claim_on_the_database_is_lost()
    {
        Storage::fake('local');
        Storage::disk('local')->put('database-imports/dump.sql', 'SELECT 1;');

        [, $server] = $this->generateTestAccount();
        $database = $this->createDatabase($server);

        $status = $this->app->make(DatabaseImportStatusService::class);
        $token = $status->start($database);
        $status->clear($database);
        $status->start($database);

        $this->mock(DatabaseImportService::class)->shouldNotReceive('fromFile');

        $this->app->call([new ImportDatabaseJob($database->id, 'database-imports/dump.sql', null, $token, true), 'handle']);

        $this->assertTrue($status->isRunning($database));
        Storage::disk('local')->assertMissing('database-imports/dump.sql');
    }

    public function test_job_reports_an_import_that_expired_before_it_started()
    {
        Storage::fake('local');
        Storage::disk('local')->put('database-imports/dump.sql', 'SELECT 1;');

        [, $server] = $this->generateTestAccount();
        $database = $this->createDatabase($server);

        $status = $this->app->make(DatabaseImportStatusService::class);
        $token = $status->start($database);
        $status->clear($database);

        $this->mock(DatabaseImportService::class)->shouldNotReceive('fromFile');

        $this->app->call([new ImportDatabaseJob($database->id, 'database-imports/dump.sql', null, $token, true), 'handle']);

        $this->assertSame(DatabaseImportStatusService::STATE_FAILED, $status->get($database)['state']);
        $this->assertSame(DatabaseImportException::TIMED_OUT, $status->get($database)['error']);
        Storage::disk('local')->assertMissing('database-imports/dump.sql');
    }

    public function test_remote_capture_progress_is_separate_from_applied_statements()
    {
        [, $server] = $this->generateTestAccount();
        $database = $this->createDatabase($server);
        $status = $this->app->make(DatabaseImportStatusService::class);
        $token = $status->start($database);

        $this->mock(DatabaseImportService::class)->expects('fromRemote')->andReturnUsing(
            function ($database, $remote, $wipe, $progress, $captureProgress) use ($status) {
                $captureProgress(12);
                $this->assertSame('capturing', $status->get($database)['phase']);
                $this->assertSame(12, $status->get($database)['captured_statements']);
                $this->assertSame(0, $status->get($database)['statements']);

                $progress(0);
                $this->assertSame('importing', $status->get($database)['phase']);
                $progress(5);
                $this->assertSame(5, $status->get($database)['statements']);
                $this->assertSame(12, $status->get($database)['captured_statements']);

                return 12;
            }
        );
        $remote = ['host' => 'db.example.com', 'port' => 3306, 'database' => 'source', 'username' => 'user', 'password' => null];
        $this->app->call([new ImportDatabaseJob($database->id, null, $remote, $token), 'handle']);

        $this->assertSame(DatabaseImportStatusService::STATE_COMPLETED, $status->get($database)['state']);
        $this->assertSame(12, $status->get($database)['statements']);
        $status->captureProgress($database, 99);
        $this->assertSame(12, $status->get($database)['captured_statements']);
    }

    public function test_job_records_why_an_import_failed()
    {
        [, $server] = $this->generateTestAccount();
        $database = $this->createDatabase($server);

        $status = $this->app->make(DatabaseImportStatusService::class);
        $token = $status->start($database);

        $this->mock(DatabaseImportService::class)
            ->expects('fromRemote')
            ->andThrow(new DatabaseImportException(DatabaseImportException::REMOTE_ACCESS_DENIED));

        $remote = ['host' => 'db.example.com', 'port' => 3306, 'database' => 'source', 'username' => 'user', 'password' => null];
        $this->app->call([new ImportDatabaseJob($database->id, null, $remote, $token), 'handle']);

        $this->assertSame(DatabaseImportStatusService::STATE_FAILED, $status->get($database)['state']);
        $this->assertSame(DatabaseImportException::REMOTE_ACCESS_DENIED, $status->get($database)['error']);
        $this->assertNotNull($status->start($database));
    }

    public function test_file_import_tracks_mode_changes_without_querying_it_for_every_insert()
    {
        [, $server] = $this->generateTestAccount();
        $database = $this->createDatabase($server);
        $expected = [
            "/*!40101 SET SQL_MODE = 'NO_BACKSLASH_ESCAPES' */",
            'CREATE TABLE paths (value TEXT)',
            "INSERT INTO paths VALUES ('C:\\')",
            "INSERT INTO paths VALUES ('D:\\')",
            "REPLACE INTO paths VALUES ('it''s; literal')",
            "SET SQL_MODE = ''",
            "INSERT INTO paths VALUES ('it\\'s; escaped')",
        ];
        $executed = [];
        $mode = '';
        $modeQueries = 0;
        $target = \Mockery::mock(\PDO::class);
        $target->shouldReceive('query')->andReturnUsing(function (string $sql) use (&$executed, &$mode, &$modeQueries) {
            $result = \Mockery::mock(\PDOStatement::class);
            if ($sql === 'SELECT @@SESSION.sql_mode') {
                $modeQueries++;
                $result->expects('fetchColumn')->andReturn($mode);
            } else {
                $executed[] = $sql;
                if (str_starts_with($sql, '/*!40101 SET')) {
                    $mode = 'NO_BACKSLASH_ESCAPES';
                } elseif ($sql === "SET SQL_MODE = ''") {
                    $mode = '';
                }
                $result->expects('closeCursor')->andReturn(true);
            }

            return $result;
        });
        $this->mock(DatabaseConnectionFactory::class)->expects('import')->andReturnUsing(fn ($database, $import) => $import($target));
        $path = tempnam(sys_get_temp_dir(), 'sql');
        file_put_contents($path, implode(';', $expected).';');

        try {
            $this->assertSame(count($expected), $this->app->make(DatabaseImportService::class)->fromFile($database, $path));
            $this->assertSame($expected, $executed);
            $this->assertSame(2, $modeQueries);
        } finally {
            unlink($path);
        }
    }

    #[DataProvider('modeQueryFailureDataProvider')]
    public function test_job_records_mode_query_errors_even_when_the_reader_advances(bool $afterFirstStatement)
    {
        Storage::fake('local');
        [, $server] = $this->generateTestAccount();
        $database = $this->createDatabase($server);
        $path = 'database-imports/mode-error.sql';
        Storage::disk('local')->put($path, ($afterFirstStatement ? 'SELECT 1;' : '')."SELECT 'quoted';");
        $exception = new \PDOException('Lost connection');
        $exception->errorInfo = ['HY000', 2006, 'MySQL server has gone away'];
        $target = \Mockery::mock(\PDO::class);
        if ($afterFirstStatement) {
            $result = \Mockery::mock(\PDOStatement::class);
            $result->expects('closeCursor')->andReturn(true);
            $target->expects('query')->with('SELECT 1')->andReturn($result);
        }
        $target->expects('query')->with('SELECT @@SESSION.sql_mode')->andThrow($exception);
        $this->mock(DatabaseConnectionFactory::class)->expects('import')->andReturnUsing(fn ($database, $import) => $import($target));
        $status = $this->app->make(DatabaseImportStatusService::class);
        $token = $status->start($database);

        $this->app->call([new ImportDatabaseJob($database->id, $path, null, $token), 'handle']);

        $this->assertSame(DatabaseImportStatusService::STATE_FAILED, $status->get($database)['state']);
        $this->assertSame(DatabaseImportException::CONNECTION_FAILED, $status->get($database)['error']);
        $this->assertSame('MySQL server has gone away', $status->get($database)['detail']);
        $this->assertFalse($status->isRunning($database));
        Storage::disk('local')->assertMissing($path);
    }

    public static function modeQueryFailureDataProvider(): array
    {
        return ['before first statement' => [false], 'after first statement' => [true]];
    }

    #[DataProvider('restrictedImportDataProvider')]
    public function test_imports_preserve_game_host_restrictions_and_database_boundaries(bool $remote): void
    {
        $connection = $this->app->make('db')->connection();
        if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'])) {
            $this->markTestSkipped('Requires a MySQL or MariaDB host with account-management privileges.');
        }

        $encrypter = $this->app->make(Encrypter::class);
        $host = new DatabaseHost([
            'host' => $connection->getConfig('host'),
            'port' => $connection->getConfig('port'),
            'username' => $connection->getConfig('username'),
            'password' => $encrypter->encrypt($connection->getConfig('password') ?? ''),
        ]);
        $suffix = bin2hex(random_bytes(8));
        $database = new Database([
            'database' => 'import_'.$suffix, 'username' => 'game_'.$suffix,
            'remote' => '198.51.100.20', 'password' => $encrypter->encrypt('game-password'),
        ]);
        $database->setRelation('host', $host);
        $factory = new class($encrypter) extends DatabaseConnectionFactory
        {
            protected function resolve(string $host): string
            {
                return $host;
            }
        };
        $admin = $factory->forHost($host);
        $source = 'importX'.$suffix;
        $path = tempnam(sys_get_temp_dir(), 'restricted-import');
        $sql = 'CREATE TABLE items (value INT); INSERT INTO items VALUES (42); CREATE VIEW item_view AS SELECT value FROM items;';

        try {
            $admin->exec('CREATE DATABASE `'.$database->database.'`');
            $admin->exec('CREATE DATABASE `'.$source.'`');
            $admin->exec("CREATE USER '".$database->username."'@'198.51.100.20' IDENTIFIED BY 'game-password'");
            $admin->exec('GRANT ALL PRIVILEGES ON `'.$database->database.'`.* TO \''.$database->username."'@'198.51.100.20'");
            $admin->exec('USE `'.$source.'`');
            foreach (explode(';', rtrim($sql, ';')) as $statement) {
                $admin->exec($statement);
            }
            try {
                $factory->forDatabase($database);
                $this->fail('The game account must reject the Panel source address.');
            } catch (\PDOException $exception) {
                $this->assertContains($exception->errorInfo[1], [1045, 1130]);
            }

            $this->app->instance(DatabaseConnectionFactory::class, $factory);
            $service = $this->app->make(DatabaseImportService::class);
            if ($remote) {
                $this->assertGreaterThan(0, $service->fromRemote($database, [
                    'host' => $host->host, 'port' => $host->port, 'database' => $source,
                    'username' => $host->username, 'password' => $connection->getConfig('password'),
                ]));
            } else {
                $definer = '`'.$database->username.'`@`'.$database->remote.'`';
                file_put_contents($path, str_replace('CREATE VIEW', 'CREATE DEFINER='.$definer.' SQL SECURITY DEFINER VIEW', $sql).
                    "\nDELIMITER $$\nCREATE DEFINER=".$definer." PROCEDURE read_items() SELECT value FROM items$$\n".
                    '/*!50106 CREATE*/ /*!50117 DEFINER='.$definer.'*/ /*!50106 EVENT imported_event ON SCHEDULE EVERY 1 DAY DISABLE DO SELECT 1 */'."$$\n");
                $this->assertSame(5, $service->fromFile($database, $path));
                $result = $admin->query('CALL `'.$database->database.'`.read_items()');
                $this->assertSame(42, (int) $result->fetchColumn());
                $result->closeCursor();
                $this->assertSame('DISABLED', $admin->query("SELECT STATUS FROM information_schema.events WHERE EVENT_SCHEMA = '".$database->database."' AND EVENT_NAME = 'imported_event'")->fetchColumn());
            }
            $this->assertSame(42, (int) $admin->query('SELECT value FROM `'.$database->database.'`.item_view')->fetchColumn());
            $this->assertSame(['198.51.100.20'], $admin->query("SELECT Host FROM mysql.user WHERE User = '".$database->username."'")->fetchAll(\PDO::FETCH_COLUMN));
            $this->assertSame('198.51.100.20', $database->remote);

            try {
                $factory->import($database, function (\PDO $target) use ($source): int {
                    $target->exec('DROP TABLE `'.$source.'`.items');

                    return 0;
                });
                $this->fail('Import SQL must not modify a different database.');
            } catch (\PDOException $exception) {
                $this->assertContains($exception->errorInfo[1], [1044, 1142]);
            }
            $this->assertSame(42, (int) $admin->query('SELECT value FROM `'.$source.'`.items')->fetchColumn());
            $account = "'ri_".substr(hash('sha256', $database->username), 0, 29)."'@'%'";
            $this->assertStringContainsString('ACCOUNT LOCK', implode(' ', $admin->query('SHOW CREATE USER '.$account)->fetch()));
        } finally {
            $admin->exec('DROP DATABASE IF EXISTS `'.$database->database.'`');
            $admin->exec('DROP DATABASE IF EXISTS `'.$source.'`');
            $factory->deleteImportUser($database);
            $admin->exec("DROP USER IF EXISTS '".$database->username."'@'198.51.100.20'");
            unlink($path);
        }
    }

    public static function restrictedImportDataProvider(): array
    {
        return ['SQL file' => [false], 'remote database' => [true]];
    }

    private function createDatabase(Server $server): Database
    {
        return Database::factory()->create([
            'server_id' => $server->id,
            'database_host_id' => DatabaseHost::factory()->create()->id,
        ]);
    }

    private function databaseLink(Server $server, Database $database, string $append): string
    {
        return $this->link($server, '/databases/'.$this->app->make(HashidsInterface::class)->encode($database->id).$append);
    }
}
