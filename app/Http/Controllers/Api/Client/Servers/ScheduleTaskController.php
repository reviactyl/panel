<?php

namespace App\Http\Controllers\Api\Client\Servers;

use App\Exceptions\Http\HttpForbiddenException;
use App\Exceptions\Model\DataValidationException;
use App\Exceptions\Repository\RecordNotFoundException;
use App\Exceptions\Service\ServiceLimitExceededException;
use App\Facades\Activity;
use App\Http\Controllers\Api\Client\ClientApiController;
use App\Http\Requests\Api\Client\ClientApiRequest;
use App\Http\Requests\Api\Client\Servers\Schedules\StoreTaskRequest;
use App\Models\Permission;
use App\Models\Schedule;
use App\Models\Server;
use App\Models\Task;
use App\Repositories\Eloquent\TaskRepository;
use App\Transformers\Api\Client\TaskTransformer;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ScheduleTaskController extends ClientApiController
{
    /**
     * ScheduleTaskController constructor.
     */
    public function __construct(
        private ConnectionInterface $connection,
        private TaskRepository $repository,
    ) {
        parent::__construct();
    }

    /**
     * Create a new task for a given schedule and store it in the database.
     *
     * @throws DataValidationException
     * @throws ServiceLimitExceededException
     */
    public function store(StoreTaskRequest $request, Server $server, Schedule $schedule): array
    {
        if ($server->backup_limit === 0 && $request->action === 'backup') {
            throw new HttpForbiddenException("A backup task cannot be created when the server's backup limit is set to 0.");
        }

        /** @var Task $task */
        $task = $this->connection->transaction(function () use ($request, $schedule) {
            $schedule->newQuery()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();

            $limit = config('panel.client_features.schedules.per_schedule_task_limit', 10);
            if ($schedule->tasks()->count() >= $limit) {
                throw new ServiceLimitExceededException("Schedules may not have more than $limit tasks associated with them. Creating this task would put this schedule over the limit.");
            }

            /** @var Task|null $lastTask */
            $lastTask = $schedule->tasks()->orderByDesc('sequence_id')->first();

            $sequenceId = ($lastTask->sequence_id ?? 0) + 1;
            $requestSequenceId = $request->integer('sequence_id', $sequenceId);

            // Ensure that the sequence id is at least 1.
            if ($requestSequenceId < 1) {
                $requestSequenceId = 1;
            }

            // If the sequence id from the request is greater than or equal to the next available
            // sequence id, we don't need to do anything special.  Otherwise, we need to update
            // the sequence id of all tasks that are greater than or equal to the request sequence
            // id to be one greater than the current value.
            if ($requestSequenceId < $sequenceId) {
                $schedule->tasks()
                    ->where('sequence_id', '>=', $requestSequenceId)
                    ->increment('sequence_id');
                $sequenceId = $requestSequenceId;
            }

            $task = $this->repository->create([
                'schedule_id' => $schedule->id,
                'sequence_id' => $sequenceId,
                'action' => $request->input('action'),
                'payload' => $request->input('payload') ?? '',
                'time_offset' => $request->input('time_offset'),
                'continue_on_failure' => $request->boolean('continue_on_failure'),
            ]);

            $this->clearFirstTaskOffset($schedule);

            return $task->refresh();
        });

        Activity::event('server:task.create')
            ->subject($schedule, $task)
            ->property(['name' => $schedule->name, 'action' => $task->action, 'payload' => $task->payload])
            ->log();

        return $this->fractal->item($task)
            ->transformWith($this->getTransformer(TaskTransformer::class))
            ->toArray();
    }

    /**
     * Updates a given task for a server.
     *
     * @throws DataValidationException
     * @throws RecordNotFoundException
     */
    public function update(StoreTaskRequest $request, Server $server, Schedule $schedule, Task $task): array
    {
        if ($schedule->id !== $task->schedule_id || $server->id !== $schedule->server_id) {
            throw new NotFoundHttpException();
        }

        if ($server->backup_limit === 0 && $request->action === 'backup') {
            throw new HttpForbiddenException("A backup task cannot be created when the server's backup limit is set to 0.");
        }

        /** @var Task $task */
        $task = $this->connection->transaction(function () use ($request, $schedule, $task) {
            $schedule->newQuery()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            $tasks = $schedule->tasks()->orderBy('sequence_id')->orderBy('id')->get();
            foreach ($tasks as $index => $scheduledTask) {
                if ($scheduledTask->sequence_id !== $index + 1) {
                    $scheduledTask->update(['sequence_id' => $index + 1]);
                }
            }
            $task->refresh();
            $sequenceId = max(1, min($request->integer('sequence_id', $task->sequence_id), $tasks->count()));

            // Shift all other tasks in the schedule up or down to make room for the new task.
            if ($sequenceId < $task->sequence_id) {
                $schedule->tasks()
                    ->where('sequence_id', '>=', $sequenceId)
                    ->where('sequence_id', '<', $task->sequence_id)
                    ->increment('sequence_id');
            } elseif ($sequenceId > $task->sequence_id) {
                $schedule->tasks()
                    ->where('sequence_id', '>', $task->sequence_id)
                    ->where('sequence_id', '<=', $sequenceId)
                    ->decrement('sequence_id');
            }

            $task = $this->repository->update($task->id, [
                'sequence_id' => $sequenceId,
                'action' => $request->input('action'),
                'payload' => $request->input('payload') ?? '',
                'time_offset' => $request->input('time_offset'),
                'continue_on_failure' => $request->boolean('continue_on_failure'),
            ]);

            $this->clearFirstTaskOffset($schedule);

            return $task->refresh();
        });

        Activity::event('server:task.update')
            ->subject($schedule, $task)
            ->property(['name' => $schedule->name, 'action' => $task->action, 'payload' => $task->payload])
            ->log();

        return $this->fractal->item($task)
            ->transformWith($this->getTransformer(TaskTransformer::class))
            ->toArray();
    }

    /**
     * Delete a given task for a schedule. If there are subsequent tasks stored in the database
     * for this schedule their sequence IDs are decremented properly.
     *
     * @throws \Exception
     */
    public function delete(ClientApiRequest $request, Server $server, Schedule $schedule, Task $task): JsonResponse
    {
        if ($task->schedule_id !== $schedule->id || $schedule->server_id !== $server->id) {
            throw new NotFoundHttpException();
        }

        if (! $request->user()->can(Permission::ACTION_SCHEDULE_UPDATE, $server)) {
            throw new HttpForbiddenException('You do not have permission to perform this action.');
        }

        $this->connection->transaction(function () use ($schedule, $task) {
            $schedule->newQuery()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            $task->refresh();
            $schedule->tasks()
                ->where('sequence_id', '>', $task->sequence_id)
                ->decrement('sequence_id');
            $task->delete();
            $this->clearFirstTaskOffset($schedule);

            if ($task->is_queued) {
                $schedule->update(['is_processing' => false, 'last_run_at' => now()]);
            }
        });

        Activity::event('server:task.delete')->subject($schedule, $task)->property('name', $schedule->name)->log();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function clearFirstTaskOffset(Schedule $schedule): void
    {
        $firstTask = $schedule->tasks()->orderBy('sequence_id')->orderBy('id')->first();
        if ($firstTask && $firstTask->time_offset !== 0) {
            $firstTask->update(['time_offset' => 0]);
        }
    }
}
