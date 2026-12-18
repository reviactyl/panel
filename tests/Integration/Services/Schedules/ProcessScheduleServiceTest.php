<?php

namespace Tests\Integration\Services\Schedules;

use App\Exceptions\DisplayException;
use App\Jobs\Schedule\RunTaskJob;
use App\Models\Schedule;
use App\Models\Task;
use App\Repositories\Agent\DaemonCommandRepository;
use App\Repositories\Agent\DaemonServerRepository;
use App\Services\Schedules\ProcessScheduleService;
use Carbon\CarbonImmutable;
use Exception;
use GuzzleHttp\Psr7\Response;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Integration\IntegrationTestCase;
use Tests\Traits\Integration\UsesCommittedDatabase;
use Throwable;

class ProcessScheduleServiceTest extends IntegrationTestCase
{
    use UsesCommittedDatabase;

    public function test_command_dispatches_overdue_and_current_schedules()
    {
        Bus::fake();
        $server = $this->createServerModel();
        $tasks = [];

        foreach ([CarbonImmutable::now()->subMinute(), CarbonImmutable::now()] as $nextRunAt) {
            $schedule = Schedule::factory()->create([
                'server_id' => $server->id,
                'is_active' => true,
                'is_processing' => false,
                'next_run_at' => $nextRunAt,
            ]);
            $tasks[] = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 1]);
        }

        $this->artisan('p:schedule:process')->assertSuccessful();

        Bus::assertDispatchedTimes(RunTaskJob::class, 2);
        foreach ($tasks as $task) {
            Bus::assertDispatched(RunTaskJob::class, fn (RunTaskJob $job) => $job->taskId === $task->id);
            $this->assertTrue($task->refresh()->is_queued);
            $this->assertTrue($task->schedule->is_processing);
            $this->assertTrue($task->schedule->next_run_at->isFuture());
        }
    }

    #[DataProvider('lastRunDataProvider')]
    public function test_command_preserves_last_run_when_offline_schedule_is_skipped(?string $lastRunAt)
    {
        Bus::fake();
        $server = $this->createServerModel();
        $schedule = Schedule::factory()->create([
            'server_id' => $server->id,
            'is_active' => true,
            'is_processing' => false,
            'only_when_online' => true,
            'next_run_at' => CarbonImmutable::now()->subMinute(),
            'last_run_at' => $lastRunAt,
        ]);
        $task = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 1]);
        $lastRun = $schedule->last_run_at;
        $this->mock(DaemonServerRepository::class, function ($mock) {
            $mock->expects('setServer')->andReturnSelf();
            $mock->expects('getDetails')->andReturn(['state' => 'offline']);
        });

        $this->artisan('p:schedule:process')->assertSuccessful();

        Bus::assertNothingDispatched();
        $this->assertEquals($lastRun, $schedule->refresh()->last_run_at);
        $this->assertTrue($schedule->next_run_at->isFuture());
        $this->assertFalse($schedule->is_processing);
        $this->assertNull($schedule->processing_token);
        $this->assertFalse($task->refresh()->is_queued);
    }

    #[DataProvider('excludedScheduleDataProvider')]
    public function test_command_excludes_ineligible_schedules(array $attributes, ?string $serverStatus = null)
    {
        Bus::fake();
        $server = $this->createServerModel(['status' => $serverStatus]);
        $schedule = Schedule::factory()->create(array_merge([
            'server_id' => $server->id,
            'is_active' => true,
            'is_processing' => false,
            'next_run_at' => CarbonImmutable::now()->subMinute(),
        ], $attributes));
        $task = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 1]);
        $nextRunAt = $schedule->next_run_at;
        $processing = $schedule->is_processing;

        $this->artisan('p:schedule:process')->assertSuccessful();

        Bus::assertNothingDispatched();
        $this->assertFalse($task->refresh()->is_queued);
        $this->assertSame($processing, $schedule->refresh()->is_processing);
        $this->assertEquals($nextRunAt, $schedule->next_run_at);
    }

    /**
     * Test that a schedule with no tasks registered returns an error.
     */
    public function test_schedule_with_no_tasks_returns_exception()
    {
        $server = $this->createServerModel();
        $schedule = Schedule::factory()->create(['server_id' => $server->id]);

        $this->expectException(DisplayException::class);
        $this->expectExceptionMessage('Cannot process schedule for task execution: no tasks are registered.');

        $this->getService()->handle($schedule);
    }

    /**
     * Test that an error during the schedule update is not persisted to the database.
     */
    public function test_error_during_schedule_data_update_does_not_persist_changes()
    {
        $server = $this->createServerModel();

        /** @var Schedule $schedule */
        $schedule = Schedule::factory()->create([
            'server_id' => $server->id,
            'cron_minute' => 'hodor', // this will break the getNextRunDate() function.
        ]);

        /** @var Task $task */
        $task = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 1]);

        $this->expectException(\InvalidArgumentException::class);

        $this->getService()->handle($schedule);

        $this->assertDatabaseMissing('schedules', ['id' => $schedule->id, 'is_processing' => true]);
        $this->assertDatabaseMissing('tasks', ['id' => $task->id, 'is_queued' => true]);
    }

    public function test_failed_dispatch_leaves_schedule_due_for_retry()
    {
        $this->swap(Dispatcher::class, $dispatcher = \Mockery::mock(Dispatcher::class));

        $server = $this->createServerModel();
        $dueAt = CarbonImmutable::now()->subMinute();
        $schedule = Schedule::factory()->create([
            'server_id' => $server->id,
            'next_run_at' => $dueAt,
            'last_run_at' => null,
        ]);
        $task = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 1]);
        $failure = new \RuntimeException('Queue unavailable');
        $dispatcher->expects('dispatch')->twice()->andThrow($failure);

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $this->getService()->handle($schedule);
                $this->fail('Dispatch should have failed.');
            } catch (\RuntimeException $exception) {
                $this->assertSame($failure, $exception);
            }
        }

        $schedule->refresh();
        $this->assertFalse($schedule->is_processing);
        $this->assertFalse($task->refresh()->is_queued);
        $this->assertTrue($schedule->next_run_at->equalTo($dueAt));
        $this->assertNull($schedule->last_run_at);

        $dispatcher->expects('dispatch')->with(\Mockery::on(fn (RunTaskJob $job) => $job->taskId === $task->id && $job->afterCommit === null));
        $this->assertTrue($this->getService()->handle($schedule));
        $this->assertTrue($schedule->refresh()->is_processing);
        $this->assertTrue($task->refresh()->is_queued);
        $this->assertTrue($schedule->next_run_at->isFuture());
    }

    public function test_failed_dispatch_does_not_reset_a_newer_manual_run()
    {
        $this->swap(Dispatcher::class, $dispatcher = \Mockery::mock(Dispatcher::class));
        $server = $this->createServerModel();
        $schedule = Schedule::factory()->create([
            'server_id' => $server->id,
            'next_run_at' => CarbonImmutable::now()->subMinute(),
        ]);
        $task = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 1]);
        $failure = new \RuntimeException('Automatic submission failed');
        $dispatcher->expects('dispatchNow')->andReturnNull();
        $dispatcher->expects('dispatch')->andReturnUsing(function () use ($schedule, $failure) {
            // A manual run takes over while the automatic submission is still pending.
            // Leave its job in progress so recovery must distinguish the two executions.
            $this->assertTrue($this->getService()->handle($schedule->fresh(), true));

            throw $failure;
        });

        try {
            $this->getService()->handle($schedule);
            $this->fail('Dispatch should have failed.');
        } catch (\RuntimeException $exception) {
            $this->assertSame($failure, $exception);
        }

        $this->assertTrue($schedule->refresh()->is_processing);
        $this->assertTrue($schedule->next_run_at->isFuture());
        $this->assertTrue($task->refresh()->is_queued);
    }

    public function test_synchronous_chain_failure_does_not_replay_successful_commands()
    {
        config(['queue.default' => 'sync']);
        $server = $this->createServerModel();
        $schedule = Schedule::factory()->create(['server_id' => $server->id, 'next_run_at' => CarbonImmutable::now()->subMinute()]);
        $first = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 1, 'time_offset' => 0, 'payload' => 'first']);
        $second = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 2, 'time_offset' => 0, 'payload' => 'second', 'continue_on_failure' => false]);
        $commands = [];
        $this->mock(DaemonCommandRepository::class, function ($mock) use (&$commands) {
            $mock->shouldReceive('setServer')->andReturnSelf();
            $mock->shouldReceive('send')->andReturnUsing(function ($command) use (&$commands) {
                $commands[] = $command;
                if ($command === 'second') {
                    throw new \RuntimeException('Second task failed');
                }

                return new Response();
            });
        });

        $this->artisan('p:schedule:process')->assertSuccessful();
        $this->artisan('p:schedule:process')->assertSuccessful();

        $this->assertSame(['first', 'second'], $commands);
        $this->assertFalse($schedule->refresh()->is_processing);
        $this->assertTrue($schedule->next_run_at->isFuture());
        $this->assertNotNull($schedule->last_run_at);
        $this->assertFalse($first->refresh()->is_queued);
        $this->assertFalse($second->refresh()->is_queued);
    }

    public function test_worker_can_see_queued_state_when_dispatch_starts()
    {
        $server = $this->createServerModel();
        $schedule = Schedule::factory()->create(['server_id' => $server->id]);
        $task = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 1, 'time_offset' => 0]);
        $this->swap(Dispatcher::class, $dispatcher = \Mockery::mock(Dispatcher::class));
        $connection = $this->app->make(ConnectionInterface::class);
        config(['database.connections.schedule_observer' => $connection->getConfig()]);
        $dispatcher->expects('dispatch')->andReturnUsing(function () use ($task, $schedule) {
            $observer = DB::connection('schedule_observer');
            $this->assertTrue((bool) $observer->table('tasks')->where('id', $task->id)->value('is_queued'));
            $this->assertTrue((bool) $observer->table('schedules')->where('id', $schedule->id)->value('is_processing'));
        });

        try {
            $this->assertTrue($this->getService()->handle($schedule));
        } finally {
            DB::purge('schedule_observer');
        }
    }

    #[DataProvider('dispatchNowDataProvider')]
    public function test_completed_task_is_not_left_processing(bool $now)
    {
        config(['queue.default' => 'sync']);
        $server = $this->createServerModel();
        $schedule = Schedule::factory()->create([
            'server_id' => $server->id,
            'only_when_online' => true,
            'last_run_at' => CarbonImmutable::now()->subDay(),
        ]);
        $this->mock(DaemonServerRepository::class, function ($mock) {
            $mock->expects('setServer')->andReturnSelf();
            $mock->expects('getDetails')->andReturn(['state' => 'running']);
        });
        $task = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 1, 'time_offset' => 0]);
        $this->mock(DaemonCommandRepository::class, function ($mock) use ($task) {
            $mock->expects('setServer')->andReturnSelf();
            $mock->expects('send')->with($task->payload)->andReturn(new Response());
        });

        $this->assertTrue($this->getService()->handle($schedule, $now));
        $this->assertFalse($schedule->refresh()->is_processing);
        $this->assertFalse($task->refresh()->is_queued);
        $this->assertTrue(CarbonImmutable::now()->equalTo($schedule->last_run_at));
    }

    #[DataProvider('unavailableServerDataProvider')]
    public function test_unavailable_server_schedule_is_skipped_without_dispatching(string $state, bool $now)
    {
        Bus::fake();
        $server = $this->createServerModel();
        $schedule = Schedule::factory()->create([
            'server_id' => $server->id,
            'only_when_online' => true,
            'last_run_at' => CarbonImmutable::now()->subDay(),
        ]);
        $lastRun = $schedule->last_run_at;
        $task = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 1]);
        $this->mock(DaemonServerRepository::class, function ($mock) use ($state) {
            $mock->expects('setServer')->andReturnSelf();
            $mock->expects('getDetails')->andReturnUsing(function () use ($state) {
                $this->assertSame(0, $this->app->make(ConnectionInterface::class)->transactionLevel());
                if ($state === 'exception') {
                    throw new \RuntimeException('Agent unavailable');
                }

                return ['state' => $state];
            });
        });

        $this->assertFalse($this->getService()->handle($schedule, $now));
        Bus::assertNothingDispatched();
        $this->assertFalse($schedule->refresh()->is_processing);
        $this->assertFalse($task->refresh()->is_queued);
        $this->assertTrue($schedule->next_run_at->isFuture());
        $this->assertEquals($lastRun, $schedule->last_run_at);
        $this->assertNull($schedule->processing_token);
    }

    /**
     * Test that the first task's offset is ignored for both automatic and manual runs.
     */
    #[DataProvider('dispatchNowDataProvider')]
    public function test_first_task_is_dispatched_without_delay(bool $now)
    {
        Bus::fake();

        $server = $this->createServerModel();

        /** @var Schedule $schedule */
        $schedule = Schedule::factory()->create(['server_id' => $server->id]);

        /** @var Task $task */
        $task = Task::factory()->create(['schedule_id' => $schedule->id, 'time_offset' => 120, 'sequence_id' => 1]);

        $this->getService()->handle($schedule, $now);

        Bus::assertDispatched(RunTaskJob::class, function ($job) use ($task) {
            $this->assertInstanceOf(RunTaskJob::class, $job);
            $this->assertSame($task->id, $job->taskId);
            $this->assertNull($job->delay);

            return true;
        });

        $this->assertDatabaseHas('schedules', ['id' => $schedule->id, 'is_processing' => true]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'is_queued' => true]);
    }

    /**
     * Test that even if a schedule's task sequence gets messed up the first task based on
     * the ascending order of tasks is used.
     *
     * @see https://github.com/pterodactyl/panel/issues/2534
     */
    public function test_first_sequence_task_is_found()
    {
        Bus::fake();

        $server = $this->createServerModel();
        /** @var Schedule $schedule */
        $schedule = Schedule::factory()->create(['server_id' => $server->id]);

        /** @var Task $task */
        $task2 = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 4]);
        $task = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 2, 'time_offset' => 120]);
        $task3 = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 3]);

        $this->getService()->handle($schedule);

        Bus::assertDispatched(RunTaskJob::class, function (RunTaskJob $job) use ($task) {
            $this->assertNull($job->delay);

            return $task->id === $job->taskId;
        });

        $this->assertDatabaseHas('schedules', ['id' => $schedule->id, 'is_processing' => true]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'is_queued' => true]);
        $this->assertDatabaseHas('tasks', ['id' => $task2->id, 'is_queued' => false]);
        $this->assertDatabaseHas('tasks', ['id' => $task3->id, 'is_queued' => false]);
    }

    /**
     * Tests that a task's processing state is reset correctly if using "dispatchNow" and there is
     * an exception encountered while running it.
     *
     * @see https://github.com/pterodactyl/panel/issues/2550
     */
    #[DataProvider('failureDataProvider')]
    public function test_task_dispatched_now_is_reset_properly_if_error_is_encountered(string $failureClass)
    {
        $this->swap(Dispatcher::class, $dispatcher = \Mockery::mock(Dispatcher::class));

        $server = $this->createServerModel();
        /** @var Schedule $schedule */
        $schedule = Schedule::factory()->create(['server_id' => $server->id, 'last_run_at' => null]);
        /** @var Task $task */
        $task = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 1]);

        $failure = new $failureClass('Test thrown failure');
        $dispatcher->expects('dispatchNow')->andThrow($failure);

        try {
            $this->getService()->handle($schedule, true);
            $this->fail('Dispatch should have failed.');
        } catch (Throwable $exception) {
            $this->assertSame($failure, $exception);
        }

        $this->assertFalse($schedule->refresh()->is_processing);
        $this->assertFalse($task->refresh()->is_queued);
        $this->assertTrue(CarbonImmutable::now()->equalTo($schedule->last_run_at));
    }

    #[DataProvider('failureDataProvider')]
    public function test_synchronous_task_failure_clears_processing_without_running_next_task(string $failureClass)
    {
        Bus::fake();
        $server = $this->createServerModel();
        $schedule = Schedule::factory()->create(['server_id' => $server->id, 'last_run_at' => null]);
        $task = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 1, 'continue_on_failure' => false]);
        $next = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 2]);
        $failure = new $failureClass('Task action failed');
        $this->mock(DaemonCommandRepository::class, function ($mock) use ($failure) {
            $mock->expects('setServer')->andReturnSelf();
            $mock->expects('send')->andThrow($failure);
        });
        $this->swap(Dispatcher::class, new \Illuminate\Bus\Dispatcher($this->app));

        try {
            $this->getService()->handle($schedule, true);
            $this->fail('Task should have failed.');
        } catch (Throwable $exception) {
            $this->assertSame($failure, $exception);
        }

        $this->assertFalse($schedule->refresh()->is_processing);
        $this->assertFalse($task->refresh()->is_queued);
        $this->assertFalse($next->refresh()->is_queued);
        $this->assertTrue(CarbonImmutable::now()->equalTo($schedule->last_run_at));
        Bus::assertNothingDispatched();
    }

    public static function failureDataProvider(): array
    {
        return [[Exception::class], [\Error::class], [\TypeError::class]];
    }

    /**
     * Test that a timezone change made after the schedule was loaded is used for the next run.
     */
    public function test_next_run_uses_current_server_timezone()
    {
        Bus::fake();

        $server = $this->createServerModel();

        /** @var Schedule $schedule */
        $schedule = Schedule::factory()->create([
            'server_id' => $server->id,
            'cron_minute' => '0',
            'cron_hour' => '3',
        ]);
        Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => 1]);

        $schedule->load('server');
        $server->newQuery()->whereKey($server->id)->update(['timezone' => 'Asia/Tokyo']);

        $this->getService()->handle($schedule);

        $this->assertSame('03:00', $schedule->refresh()->next_run_at->setTimezone('Asia/Tokyo')->format('H:i'));
    }

    public static function excludedScheduleDataProvider(): array
    {
        return [
            'future' => [['next_run_at' => CarbonImmutable::now()->addDay()->toDateTimeString()]],
            'inactive' => [['is_active' => false]],
            'processing' => [['is_processing' => true]],
            'unscheduled' => [['next_run_at' => null]],
            'suspended server' => [[], 'suspended'],
            'installing server' => [[], 'installing'],
        ];
    }

    public static function unavailableServerDataProvider(): array
    {
        return [['offline', false], ['offline', true], ['stopping', false], ['stopping', true], ['exception', false], ['exception', true]];
    }

    public static function lastRunDataProvider(): array
    {
        return [[null], ['2026-01-01 12:00:00']];
    }

    public static function dispatchNowDataProvider(): array
    {
        return [[true], [false]];
    }

    private function getService(): ProcessScheduleService
    {
        return $this->app->make(ProcessScheduleService::class);
    }
}
