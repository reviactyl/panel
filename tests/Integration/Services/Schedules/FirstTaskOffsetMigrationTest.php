<?php

namespace Tests\Integration\Services\Schedules;

use App\Models\Schedule;
use App\Models\Task;
use Tests\Integration\IntegrationTestCase;

class FirstTaskOffsetMigrationTest extends IntegrationTestCase
{
    public function test_existing_first_offsets_are_cleared_even_with_sequence_gaps(): void
    {
        $server = $this->createServerModel();
        $firstTasks = [];
        $laterTasks = [];
        foreach ([1, 4] as $sequence) {
            $schedule = Schedule::factory()->create(['server_id' => $server->id]);
            $firstTasks[] = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => $sequence, 'time_offset' => 120]);
            $laterTasks[] = Task::factory()->create(['schedule_id' => $schedule->id, 'sequence_id' => $sequence + 1, 'time_offset' => 60]);
        }
        Schedule::factory()->create(['server_id' => $server->id]);

        $migration = require database_path('migrations/2026_12_08_010000_clear_first_schedule_task_offsets.php');
        $migration->up();
        $migration->up();

        foreach ($firstTasks as $task) {
            $this->assertSame(0, $task->refresh()->time_offset);
        }
        foreach ($laterTasks as $task) {
            $this->assertSame(60, $task->refresh()->time_offset);
        }
    }
}
