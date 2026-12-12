<?php

namespace Tests\Integration\Repositories;

use App\Repositories\Eloquent\DatabaseRepository;
use Illuminate\Database\Connection;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Integration\IntegrationTestCase;

/**
 * Exercises database host statements against the real test database server.
 */
class DatabaseRepositoryTest extends IntegrationTestCase
{
    private const HOST_CONNECTION = 'database_host_test';

    private const LOGIN_CONNECTION = 'database_host_login_test';

    private DatabaseRepository $repository;

    /** @var string[] */
    private array $databases = [];

    /** @var array<array{string, string}> */
    private array $users = [];

    protected function setUp(): void
    {
        parent::setUp();

        $defaultConnection = config('database.default');
        if (! in_array($defaultConnection, ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Database host integration tests require a MySQL or MariaDB test connection.');
        }

        // DDL commits open transactions, so use a dedicated connection.
        config()->set('database.connections.'.self::HOST_CONNECTION, config('database.connections.'.$defaultConnection));

        $this->repository = $this->app->make(DatabaseRepository::class);
        $this->repository->setConnection(self::HOST_CONNECTION);
    }

    protected function tearDown(): void
    {
        DB::purge(self::LOGIN_CONNECTION);

        if (isset($this->repository)) {
            foreach ($this->users as [$username, $remote]) {
                $this->repository->dropUser($username, $remote);
            }

            foreach ($this->databases as $database) {
                $this->repository->dropDatabase($database);
            }
        }

        DB::purge(self::HOST_CONNECTION);

        parent::tearDown();
    }

    public function test_grant_only_matches_the_exact_database_name(): void
    {
        $this->assertGrantIsIsolated();
    }

    public function test_grant_only_matches_the_exact_database_name_with_partial_revokes(): void
    {
        $connection = DB::connection(self::HOST_CONNECTION);
        if ($connection instanceof MySqlConnection && $connection->isMaria()) {
            $this->markTestSkipped('MariaDB has no partial_revokes.');
        }

        try {
            $original = $connection->selectOne('SELECT @@global.partial_revokes AS value')->value;
        } catch (QueryException) {
            $this->markTestSkipped('The database server does not support partial_revokes.');
        }

        $connection->statement('SET GLOBAL partial_revokes = ON');
        DB::purge(self::HOST_CONNECTION);

        try {
            $this->assertGrantIsIsolated();
        } finally {
            DB::connection(self::HOST_CONNECTION)->statement('SET GLOBAL partial_revokes = '.($original ? 'ON' : 'OFF'));
        }
    }

    public function test_identifiers_and_passwords_are_quoted(): void
    {
        $suffix = Str::lower(Str::random(8));
        $database = $this->createDatabase("odd`name_{$suffix}");
        $username = 'q_'.$suffix;
        $remote = '10.0.0.%';
        $password = "it's a \\ `pass` \"word\"";

        $this->assertTrue($this->repository->createUser($username, $remote, $password, 5));
        $this->users[] = [$username, $remote];
        $this->assertTrue($this->repository->updateUserPassword($username, $remote, $password.'!'));
        $this->assertTrue($this->repository->assignUserToDatabase($database, $username, $remote));

        $connection = DB::connection(self::HOST_CONNECTION);
        $this->assertNotNull($connection->selectOne('SELECT 1 FROM information_schema.schemata WHERE schema_name = ?', [$database]));
        $this->assertSame(5, (int) $connection->selectOne(
            'SELECT max_user_connections AS value FROM mysql.user WHERE User = ? AND Host = ?',
            [$username, $remote]
        )->value);

        $this->assertTrue($this->repository->dropUser($username, $remote));
        $this->users = [];
        $this->assertNull($connection->selectOne('SELECT 1 FROM mysql.user WHERE User = ?', [$username]));
    }

    private function assertGrantIsIsolated(): void
    {
        $suffix = Str::lower(Str::random(8));
        $other = $this->createDatabase("gx{$suffix}");
        $own = $this->createDatabase("g_{$suffix}");

        // Use the host the server sees this client as, avoiding an anonymous localhost account.
        $remote = Str::afterLast(DB::connection(self::HOST_CONNECTION)->selectOne('SELECT USER() AS value')->value, '@');
        $username = 'u_'.$suffix;
        $password = "it's-".Str::random(16);
        $this->assertTrue($this->repository->createUser($username, $remote, $password, null));
        $this->users[] = [$username, $remote];
        $this->assertTrue($this->repository->assignUserToDatabase($own, $username, $remote));
        $this->repository->flush();

        $login = $this->login($username, $password, $own);
        $login->statement("CREATE TABLE `{$own}`.`owned` (`id` INT)");
        $this->assertNotNull($login->selectOne("SELECT COUNT(*) AS value FROM `{$own}`.`owned`"));

        $visible = array_map(fn ($row) => $row->Database, $login->select('SHOW DATABASES'));
        $this->assertContains($own, $visible);
        $this->assertNotContains($other, $visible);

        try {
            $login->statement("CREATE TABLE `{$other}`.`other` (`id` INT)");
            $this->fail("The grant on {$own} also applied to {$other}.");
        } catch (QueryException $exception) {
            $this->assertStringContainsString('denied', strtolower($exception->getMessage()));
        }
    }

    private function createDatabase(string $name): string
    {
        $this->assertTrue($this->repository->createDatabase($name));
        $this->databases[] = $name;

        return $name;
    }

    private function login(string $username, string $password, string $database): Connection
    {
        DB::purge(self::LOGIN_CONNECTION);
        config()->set('database.connections.'.self::LOGIN_CONNECTION, array_merge(config('database.connections.'.self::HOST_CONNECTION), [
            'username' => $username,
            'password' => $password,
            'database' => $database,
        ]));

        return DB::connection(self::LOGIN_CONNECTION);
    }
}
