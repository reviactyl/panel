<?php

namespace App\Models\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Pdo\Sqlite;
use Spatie\QueryBuilder\Filters\Filter;

class MultiFieldServerFilter implements Filter
{
    /**
     * If we detect that the value matches an IPv4 address we will use a different type of filtering
     * to look at the allocations.
     */
    private const IPV4_REGEX = '/^(?:[0-9]{1,3}\.){3}[0-9]{1,3}(\:\d{1,5})?$/';

    /**
     * A multi-column filter for the servers table that allows you to pass in a single value and
     * search across multiple columns. This allows us to provide a very generic search ability for
     * the frontend.
     *
     * @param  string|string[]  $value
     */
    public function __invoke(Builder $query, $value, string $property)
    {
        $value = mb_strtolower(is_array($value) ? implode(',', $value) : (string) $value);

        if ($query->getQuery()->from !== 'servers') {
            throw new \BadMethodCallException('Cannot use the MultiFieldServerFilter against a non-server model.');
        }

        $ipv6 = $value;
        $port = null;
        if (preg_match('/^\[([^\]]+)\]:(\d{1,5})$/', $value, $matches)) {
            $ipv6 = $matches[1];
            $port = $matches[2];
        }

        if (filter_var($ipv6, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $query->whereHas('allocations', function (Builder $builder) use ($ipv6, $port) {
                $this->whereIpv6Address($builder, $ipv6);

                if (! is_null($port)) {
                    $column = $builder->getQuery()->getGrammar()->wrap('allocations.port');
                    $builder->whereRaw("CAST($column AS CHAR(5)) LIKE ?", ["$port%"]);
                }
            });

            return;
        }

        if (preg_match(self::IPV4_REGEX, $value) || preg_match('/^:\d{1,5}$/', $value)) {
            $query
                ->whereHas('allocations', function (Builder $builder) use ($value) {
                    $parts = explode(':', $value);

                    $builder->where(function (Builder $builder) use ($value, $parts) {
                        $builder->when(
                            ! Str::startsWith($value, ':'),
                            // When the string does not start with a ":" it means we're looking for an IP or IP:Port
                            // combo, so use a query to handle that.
                            function (Builder $builder) use ($parts) {
                                $builder->orWhere('ip', $parts[0]);
                                if (! is_null($parts[1] ?? null)) {
                                    $builder->where('port', 'LIKE', "{$parts[1]}%");
                                }
                            },
                            // Otherwise, just try to search for that specific port in the allocations.
                            function (Builder $builder) use ($value) {
                                $builder->orWhere('port', 'LIKE', substr($value, 1).'%');
                            }
                        );
                    });
                });

            return;
        }

        $query
            ->where(function (Builder $builder) use ($value) {
                $builder->where('servers.uuid', $value)
                    ->orWhere('servers.uuid', 'LIKE', "$value%")
                    ->orWhere('servers.uuidShort', $value)
                    ->orWhere('servers.external_id', $value)
                    ->orWhereRaw('LOWER(servers.name) LIKE ?', ["%$value%"]);
            });
    }

    private function whereIpv6Address(Builder $query, string $address): void
    {
        $connection = $query->getModel()->getConnection();
        $column = $query->getQuery()->getGrammar()->wrap('allocations.ip');

        switch ($connection->getDriverName()) {
            case 'mysql':
            case 'mariadb':
                $query->whereRaw("INET6_ATON($column) = INET6_ATON(?)", [$address]);
                break;
            case 'pgsql':
                $query->whereRaw(
                    "CASE WHEN pg_input_is_valid($column, 'inet') THEN CAST($column AS inet) END = CAST(? AS inet)",
                    [$address],
                );
                break;
            case 'sqlite':
                $pdo = $connection->getReadPdo();
                $pack = static function (?string $ip): ?string {
                    $packed = $ip === null ? false : @inet_pton($ip);

                    return $packed === false ? null : bin2hex($packed);
                };
                if ($pdo instanceof Sqlite) {
                    $pdo->createFunction('panel_ip_bytes', $pack, 1, Sqlite::DETERMINISTIC);
                } else {
                    $pdo->sqliteCreateFunction('panel_ip_bytes', $pack, 1, \PDO::SQLITE_DETERMINISTIC);
                }
                $query->whereRaw("panel_ip_bytes($column) = panel_ip_bytes(?)", [$address]);
                break;
            default:
                $query->where('ip', $address);
        }
    }
}
