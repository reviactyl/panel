#!/usr/bin/env bash
set -euo pipefail

if [[ $DB_CONNECTION == pgsql ]]; then
    port=5432
    options=(-e POSTGRES_DB=testing -e POSTGRES_USER=postgres -e "POSTGRES_PASSWORD=$DB_PASSWORD"
        -e PGDATA=/pgdata/data --tmpfs "/pgdata:rw,size=2g")
else
    port=3306
    options=(-e MYSQL_ALLOW_EMPTY_PASSWORD=yes -e MYSQL_DATABASE=testing --tmpfs "/var/lib/mysql:rw,size=2g")
fi

id=$(docker run --name panel-test-db -d -p "127.0.0.1::$port" "${options[@]}" "$1")
address=$(docker port "$id" "$port/tcp")
# Both images initialize over a local socket before accepting TCP connections.
for _ in {1..60}; do
    # shellcheck disable=SC2016 # PHP reads the connection settings from the environment.
    if DB_PORT="${address##*:}" php -r '
        $driver = getenv("DB_CONNECTION") === "pgsql" ? "pgsql" : "mysql";
        $dsn = "$driver:host=127.0.0.1;port=".getenv("DB_PORT").";dbname=testing";
        try {
            new PDO($dsn, getenv("DB_USERNAME"), getenv("DB_PASSWORD"));
        } catch (PDOException) {
            exit(1);
        }
    '; then
        echo "DB_PORT=${address##*:}" >> "$GITHUB_ENV"
        exit 0
    fi
    sleep 1
done
docker logs "$id"
exit 1
