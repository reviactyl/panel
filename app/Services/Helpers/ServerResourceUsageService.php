<?php

namespace App\Services\Helpers;

use App\Exceptions\Http\Connection\DaemonConnectionException;
use App\Models\Server;
use App\Repositories\Agent\DaemonServerRepository;
use GuzzleHttp\Exception\TransferException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Utils;
use Illuminate\Cache\Lock;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Cache\LockProvider;

class ServerResourceUsageService
{
    private const TTL = 20;

    private const PREVIEW_TTL = 40;

    public function __construct(private Repository $cache, private DaemonServerRepository $repository) {}

    public function cachedConsolePreview(Server $server): array
    {
        return $this->cache->get($this->previewKey($server), []);
    }

    /**
     * Direct console visits have no preceding dashboard poll. Give a nearby Agent
     * a short opportunity to return history without holding up socket startup.
     */
    public function initialConsolePreview(Server $server): array
    {
        if ($lines = $this->cachedConsolePreview($server)) {
            return $lines;
        }

        try {
            $details = $this->repository->setServer($server)->getDetailsAsync(null, 0.035)->wait();
            $this->cacheConsolePreview($this->previewKey($server), $details);

            return $this->cachedConsolePreview($server);
        } catch (TransferException|DaemonConnectionException) {
            return [];
        }
    }

    public function get(Server $server): array
    {
        $key = $this->key($server);
        $cached = $this->cache->get($key);
        if (is_array($cached)) {
            return $cached;
        }

        $fetch = fn (): array => $this->cache->remember($key, self::TTL, fn (): array => $this->repository->setServer($server)->getDetails());
        $store = $this->cache->getStore();
        $timeout = $this->lockTimeout();
        if (! $store instanceof LockProvider || $timeout <= 0) {
            return $fetch();
        }

        $lock = $store->lock($key.':lock', $timeout + 5);
        if ($lock instanceof Lock) {
            $lock->betweenBlockedAttemptsSleepFor(25);
        }

        return $lock->block($timeout + 1, $fetch);
    }

    /**
     * Resource usage for several servers at once, keyed by UUID. Cached values are used as-is
     * and the rest are fetched from their nodes concurrently, so the total wait is that of the
     * slowest node rather than the sum of all of them. A server whose usage could not be loaded
     * maps to the exception that get() would have thrown.
     *
     * @param  iterable<Server>  $servers
     * @return array<string, array|\Throwable>
     */
    public function getMany(iterable $servers): array
    {
        $results = [];
        $pending = [];
        $previewKeys = [];
        $waiting = [];
        $locks = [];
        $store = $this->cache->getStore();
        $timeout = $this->lockTimeout();
        $handler = HandlerStack::create();

        try {
            foreach ($servers as $server) {
                $cached = $this->cache->get($this->key($server));
                if (is_array($cached)) {
                    $results[$server->uuid] = $cached;

                    continue;
                }

                if ($store instanceof LockProvider && $timeout > 0) {
                    $lock = $store->lock($this->key($server).':lock', $timeout + 5);
                    if (! $lock->get()) {
                        $waiting[] = $server;

                        continue;
                    }
                    $locks[$server->uuid] = $lock;
                }

                try {
                    $previewKeys[$server->uuid] = $this->previewKey($server);
                    $pending[$server->uuid] = $this->repository->setServer($server)->getDetailsAsync($handler);
                } catch (\Throwable $exception) {
                    $results[$server->uuid] = $exception;
                }
            }

            foreach (Utils::settle($pending)->wait() as $uuid => $outcome) {
                if ($outcome['state'] === 'fulfilled') {
                    $details = $outcome['value'];
                    $this->cacheConsolePreview($previewKeys[$uuid], $details);
                    unset($details['console_preview']);
                    $this->cache->put($this->key($uuid), $details, self::TTL);
                    $results[$uuid] = $details;
                } else {
                    $results[$uuid] = $outcome['reason'];
                }
            }
        } finally {
            foreach ($locks as $lock) {
                $lock->release();
            }
        }

        foreach ($waiting as $server) {
            try {
                $results[$server->uuid] = $this->get($server);
            } catch (\Throwable $exception) {
                $results[$server->uuid] = $exception;
            }
        }

        return $results;
    }

    private function previewKey(Server $server): string
    {
        return "console-preview:{$server->node_id}:{$server->uuid}";
    }

    private function cacheConsolePreview(string $key, array $details): void
    {
        $lines = $details['console_preview'] ?? [];
        if (($details['state'] ?? null) !== 'running' || ($details['is_suspended'] ?? false)
            || ! is_array($lines) || ! $lines || ! array_is_list($lines) || array_filter($lines, 'is_string') !== $lines) {
            $this->cache->forget($key);

            return;
        }

        $this->cache->put($key, $lines, self::PREVIEW_TTL);
    }

    private function key(Server|string $server): string
    {
        return 'resources:'.($server instanceof Server ? $server->uuid : $server);
    }

    private function lockTimeout(): int
    {
        return (int) ceil((float) config('panel.guzzle.timeout', 15));
    }
}
